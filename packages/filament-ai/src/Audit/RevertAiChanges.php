<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Takes back what AI tool calls changed, newest change first: an update gets
 * its old values, a creation is deleted, a deletion is created again.
 *
 * A record is left alone, and named in the result, when someone changed it
 * after the AI did, when the person may not make that change, when a record the
 * AI created is in use by now, or when the change cannot be made. Each audit row is reverted once; the revert is itself
 * recorded, with the source "revert".
 */
class RevertAiChanges
{
    public function __construct(
        private readonly AiAuditContext $context,
        private readonly RecordDescriber $records,
        private readonly Gate $gate,
    ) {}

    /**
     * @param  Builder<Model>  $audits  rows of {@see AiChanges}
     */
    public function handle(Builder $audits, Authenticatable $user): RevertResult
    {
        $result = new RevertResult;

        /** @var Collection<int, Model> $rows */
        $rows = $audits->clone()->whereNull(AuditColumns::REVERTED_AT)->latest('id')->get();
        $blocked = $this->blockedRecords($rows, $user);

        foreach ($rows as $audit) {
            $record = self::recordKey($audit);

            if (isset($blocked[$record])) {
                $result->skip($audit, $blocked[$record]);

                continue;
            }

            if ($this->createdRecordInUse($audit)) {
                $blocked[$record] = RevertResult::IN_USE;
                $result->skip($audit, RevertResult::IN_USE);

                continue;
            }

            try {
                DB::transaction(fn () => $this->revert($audit));
                $result->reverted++;
            } catch (Throwable $exception) {
                report($exception);
                $blocked[$record] = RevertResult::FAILED;
                $result->skip($audit, RevertResult::FAILED);
            }
        }

        return $result;
    }

    /**
     * The records that are not reverted, with the reason.
     *
     * @param  Collection<int, Model>  $rows
     * @return array<string, string> record key => reason
     */
    private function blockedRecords(Collection $rows, Authenticatable $user): array
    {
        /** @var array<string, string> $blocked */
        $blocked = [];

        foreach ($rows->groupBy(fn (Model $audit): string => self::recordKey($audit)) as $record => $audits) {
            $record = (string) $record;
            /** @var Model $newest */
            $newest = $audits->first();

            if ($this->changedSince($audits)) {
                $blocked[$record] = RevertResult::CHANGED_SINCE;

                continue;
            }

            if ($audits->contains(fn (Model $audit): bool => ! $this->allowed($user, $audit))) {
                $blocked[$record] = RevertResult::NOT_ALLOWED;

                continue;
            }

            if ($newest->getAttribute('event') === 'updated' && ! $this->records->record($newest) instanceof Model) {
                $blocked[$record] = RevertResult::MISSING;
            }
        }

        return $blocked;
    }

    /**
     * Whether the record has a change after these ones that is neither among them, nor reverted, nor a revert.
     *
     * @param  Collection<int, Model>  $audits  one record's rows
     */
    private function changedSince(Collection $audits): bool
    {
        /** @var Model $first */
        $first = $audits->last();

        return AiChanges::auditModel()::query()
            ->where('auditable_type', $first->getAttribute('auditable_type'))
            ->where('auditable_id', $first->getAttribute('auditable_id'))
            ->where('id', '>', $audits->min(fn (Model $audit): mixed => $audit->getKey()))
            ->whereNotIn('id', $audits->map(fn (Model $audit): mixed => $audit->getKey())->all())
            ->whereNull(AuditColumns::REVERTED_AT)
            ->where(fn (Builder $query): Builder => $query
                ->whereNull(AuditColumns::SOURCE)
                ->orWhere(AuditColumns::SOURCE, '!=', AiAuditContext::SOURCE_REVERT))
            ->exists();
    }

    /**
     * The host decides (`filament-ai.audit.authorize_revert`, an invokable class
     * `(Authenticatable $user, ?Model $record, Model $audit): bool`); without it the record's policy does.
     */
    private function allowed(Authenticatable $user, Model $audit): bool
    {
        $record = $this->records->record($audit);
        $hook = config('filament-ai.audit.authorize_revert');

        $authorize = is_string($hook) && class_exists($hook) ? app($hook) : null;

        if (is_callable($authorize)) {
            return (bool) $authorize($user, $record, $audit);
        }

        $ability = match ($audit->getAttribute('event')) {
            'created' => 'delete',
            'deleted' => 'create',
            default => 'update',
        };
        $subject = $record ?? self::recordClass($audit);

        return $this->gate->getPolicyFor($subject) !== null
            && $this->gate->forUser($user)->allows($ability, $subject);
    }

    /**
     * Deleting a created record takes along what hangs on it. The host knows what that is
     * (`filament-ai.audit.created_record_in_use`, an invokable class `(Model $record): bool`).
     */
    private function createdRecordInUse(Model $audit): bool
    {
        $hook = config('filament-ai.audit.created_record_in_use');
        $inUse = is_string($hook) && class_exists($hook) ? app($hook) : null;

        if ($audit->getAttribute('event') !== 'created' || ! is_callable($inUse)) {
            return false;
        }

        $record = $this->records->record($audit);

        return $record instanceof Model && (bool) $inUse($record);
    }

    private function revert(Model $audit): void
    {
        $this->context->run([
            'source' => AiAuditContext::SOURCE_REVERT,
            'conversation_id' => AuditColumns::text($audit, AuditColumns::CONVERSATION),
            'mcp_token_id' => AuditColumns::text($audit, AuditColumns::MCP_TOKEN),
            'tool' => AuditColumns::text($audit, AuditColumns::TOOL),
            'tool_call_id' => AuditColumns::text($audit, AuditColumns::TOOL_CALL),
        ], function () use ($audit): void {
            $record = $this->records->record($audit);

            match ($audit->getAttribute('event')) {
                'created' => $record instanceof Model ? $this->delete($record) : null,
                'deleted' => $record instanceof Model ? null : $this->createAgain($audit),
                default => $this->restoreOldValues($audit, $record),
            };
        });

        $audit->forceFill([AuditColumns::REVERTED_AT => now()])->save();
    }

    private function restoreOldValues(Model $audit, ?Model $record): void
    {
        if (! $record instanceof Model) {
            return;
        }

        foreach ((array) $audit->getAttribute('old_values') as $attribute => $value) {
            $record->setAttribute((string) $attribute, $value);
        }

        $record->save();
    }

    private function createAgain(Model $audit): void
    {
        $class = self::recordClass($audit);
        $record = new $class;
        /** @var array<string, mixed> $values */
        $values = (array) $audit->getAttribute('old_values');
        $record->forceFill($values);

        // A model with eloquent-rich-crud's guard refuses a plain create.
        method_exists($record, 'createAllowed') ? $record->createAllowed() : $record->save();
    }

    private function delete(Model $record): void
    {
        // A model with eloquent-rich-crud's guard refuses a plain delete.
        method_exists($record, 'deleteAllowed') ? $record->deleteAllowed() : $record->delete();
    }

    /**
     * @return class-string<Model>
     */
    private static function recordClass(Model $audit): string
    {
        $type = AuditColumns::text($audit, 'auditable_type') ?? '';

        /** @var class-string<Model> $class */
        $class = Relation::getMorphedModel($type) ?? $type;

        return $class;
    }

    private static function recordKey(Model $audit): string
    {
        return AuditColumns::text($audit, 'auditable_type').'|'.AuditColumns::text($audit, 'auditable_id');
    }
}
