<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit;

use BeegoodIT\LaravelRichCrud\HasRichCrud;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Takes back what AI tool calls changed, newest change first: an update gets
 * its old values, a creation is deleted, a deletion is created again.
 *
 * A record is left alone, and named in the result, when someone changed it
 * after the AI did, when the person may not make that change, when a record the
 * AI created is in use by now, or when the change cannot be made. That is decided
 * for all changes first, so a record left alone keeps the AI's later changes too.
 * Each audit row is reverted once; the revert is itself recorded, with the source "revert".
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

            if (! isset($blocked[$record])) {
                $reason = $this->tryToRevert($audit, $rows, $blocked);

                if ($reason === null) {
                    $result->reverted++;

                    continue;
                }

                $blocked[$record] = $reason;
            }

            $result->skip($audit, $blocked[$record]);
        }

        return $result;
    }

    /**
     * Reverts one change, or says why not. The checks run again here, with the record locked: someone may
     * have changed it since they ran for all changes.
     *
     * @param  Collection<int, Model>  $rows
     * @param  array<string, string>  $blocked
     */
    private function tryToRevert(Model $audit, Collection $rows, array $blocked): ?string
    {
        $record = self::recordKey($audit);

        try {
            return DB::transaction(function () use ($audit, $rows, $blocked, $record): ?string {
                $this->records->record($audit, lock: true);

                if ($this->changedSince($rows->filter(fn (Model $row): bool => self::recordKey($row) === $record))) {
                    return RevertResult::CHANGED_SINCE;
                }

                if ($this->createdRecordInUse($audit, self::reverting($rows, $blocked))) {
                    return RevertResult::IN_USE;
                }

                $this->revert($audit);

                return null;
            });
        } catch (Throwable $exception) {
            report($exception);

            return RevertResult::FAILED;
        }
    }

    /**
     * The changes that are taken back, without those of records that are left alone.
     *
     * @param  Collection<int, Model>  $rows
     * @param  array<string, string>  $blocked
     * @return Collection<int, Model>
     */
    private static function reverting(Collection $rows, array $blocked): Collection
    {
        return $rows->reject(fn (Model $audit): bool => isset($blocked[self::recordKey($audit)]))->values();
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

                continue;
            }

            if (! $this->oldValuesFit($audits)) {
                $blocked[$record] = RevertResult::NO_LONGER_FITS;
            }
        }

        // A record that stays may keep another one in use (a Task its Project), so until no more are found.
        do {
            $before = count($blocked);
            $reverting = self::reverting($rows, $blocked);

            foreach ($reverting as $audit) {
                if ($this->createdRecordInUse($audit, $reverting)) {
                    $blocked[self::recordKey($audit)] = RevertResult::IN_USE;
                }
            }
        } while (count($blocked) > $before);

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
        $authorize = self::hook('authorize_revert');

        if ($authorize !== null) {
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
     * (`filament-ai.audit.created_record_in_use`, an invokable class
     * `(Model $record, Collection $reverting, Model $audit): bool`). `$reverting` are the changes taken back
     * together: what they created on the record does not count, it goes first.
     *
     * @param  Collection<int, Model>  $reverting
     */
    private function createdRecordInUse(Model $audit, Collection $reverting): bool
    {
        $inUse = self::hook('created_record_in_use');

        if ($audit->getAttribute('event') !== 'created' || $inUse === null) {
            return false;
        }

        $record = $this->records->record($audit);

        return $record instanceof Model && (bool) $inUse($record, $reverting, $audit);
    }

    /**
     * Whether the record, as it is once all these changes are taken back, still fits. The host knows
     * (`filament-ai.audit.old_values_fit`, an invokable class `(Model $record): bool`).
     *
     * @param  Collection<int, Model>  $audits  one record's rows, newest first
     */
    private function oldValuesFit(Collection $audits): bool
    {
        $fits = self::hook('old_values_fit');
        /** @var Model $oldest */
        $oldest = $audits->last();

        if ($fits === null || $oldest->getAttribute('event') === 'created') {
            return true;
        }

        $class = self::recordClass($oldest);
        $record = $this->records->record($oldest) ?? new $class;

        foreach ($audits as $audit) {
            $record->setRawAttributes(array_merge($record->getAttributes(), (array) $audit->getAttribute('old_values')));
        }

        return (bool) $fits($record);
    }

    private static function hook(string $name): ?callable
    {
        $class = config('filament-ai.audit.'.$name);
        $hook = is_string($class) && class_exists($class) ? app($class) : null;

        return is_callable($hook) ? $hook : null;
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

        $audit->forceFill([AuditColumns::REVERTED_AT => now()]);
        $this->save($audit);
    }

    private function restoreOldValues(Model $audit, ?Model $record): void
    {
        if (! $record instanceof Model) {
            return;
        }

        // The audit holds the values as they are in the database: casts and mutators must not touch them again.
        /** @var array<string, mixed> $values */
        $values = (array) $audit->getAttribute('old_values');
        $record->setRawAttributes(array_merge($record->getAttributes(), $values));
        $this->save($record);
    }

    private function createAgain(Model $audit): void
    {
        $class = self::recordClass($audit);
        $record = new $class;
        /** @var array<string, mixed> $values */
        $values = (array) $audit->getAttribute('old_values');
        $record->setRawAttributes(array_merge($record->getAttributes(), $values));
        $isBack = self::hook('deleted_record_is_back');

        if ($isBack !== null && (bool) $isBack($record)) {
            return;
        }

        $this->save($record);
    }

    private function save(Model $record): void
    {
        $saved = in_array(HasRichCrud::class, class_uses_recursive($record), true)
            ? $record->pure()->save()
            : $record->save();

        if ($saved !== true) {
            throw new RuntimeException('The record refused the revert save.');
        }
    }

    private function delete(Model $record): void
    {
        $deleted = in_array(HasRichCrud::class, class_uses_recursive($record), true)
            ? $record->pure()->delete()
            : $record->delete();

        if ($deleted !== true) {
            throw new RuntimeException('The record refused the revert deletion.');
        }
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
