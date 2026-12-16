<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;

/**
 * Names an audited record for a person and links to its page. The host knows
 * its models: `filament-ai.audit.describe_record` names an invokable class
 * `(?Model $record, string $type, string $id, Model $audit): ?array{label: string, url?: string|null}`.
 * Without a record it no longer exists; {@see AuditedValues} reads its name from the audit.
 */
class RecordDescriber
{
    /**
     * @return array{label: string, url: string|null}
     */
    public function describe(Model $audit): array
    {
        $type = AuditColumns::text($audit, 'auditable_type') ?? '';
        $id = AuditColumns::text($audit, 'auditable_id') ?? '';

        $hook = config('filament-ai.audit.describe_record');
        $describe = is_string($hook) && class_exists($hook) ? app($hook) : null;
        $described = is_callable($describe) ? $describe($this->record($audit), $type, $id, $audit) : null;

        if (is_array($described) && is_string($described['label'] ?? null) && $described['label'] !== '') {
            return ['label' => $described['label'], 'url' => is_string($described['url'] ?? null) ? $described['url'] : null];
        }

        $class = Relation::getMorphedModel($type) ?? $type;

        return ['label' => Str::headline(class_basename($class)).' '.Str::limit($id, 8, '…'), 'url' => null];
    }

    public function record(Model $audit, bool $lock = false): ?Model
    {
        $type = AuditColumns::text($audit, 'auditable_type') ?? '';
        $id = AuditColumns::text($audit, 'auditable_id');
        $class = Relation::getMorphedModel($type) ?? $type;

        if ($id === null || ! class_exists($class) || ! is_subclass_of($class, Model::class)) {
            return null;
        }

        return $class::query()->whereKey($id)->when($lock, fn (Builder $query): Builder => $query->lockForUpdate())->first();
    }
}
