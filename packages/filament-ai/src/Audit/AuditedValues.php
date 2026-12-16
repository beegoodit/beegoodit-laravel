<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit;

/**
 * What the audit knows about a record, also when the record no longer exists.
 */
final class AuditedValues
{
    private const LOOK_BACK = 50;

    /**
     * The newest recorded value of the attribute; null when no change of the record has one.
     */
    public static function of(string $type, string $id, string $attribute): ?string
    {
        if ($type === '' || $id === '') {
            return null;
        }

        $audits = AiChanges::auditModel()::query()
            ->where('auditable_type', $type)
            ->where('auditable_id', $id)
            ->latest('id')
            ->limit(self::LOOK_BACK)
            ->get();

        // Read in PHP: owen-it's value columns are text, which not every database can search as JSON.
        foreach ($audits as $audit) {
            foreach (['new_values', 'old_values'] as $column) {
                $value = ((array) $audit->getAttribute($column))[$attribute] ?? null;

                if (is_scalar($value) && (string) $value !== '') {
                    return (string) $value;
                }
            }
        }

        return null;
    }
}
