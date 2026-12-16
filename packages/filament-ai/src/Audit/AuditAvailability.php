<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit;

use OwenIt\Auditing\Contracts\Auditable;
use Throwable;

/**
 * Whether the AI's changes are recorded: owen-it/laravel-auditing is optional
 * for filament-ai. Without it the write tools work, unrecorded.
 */
final class AuditAvailability
{
    private static bool $ready = false;

    public static function installed(): bool
    {
        return interface_exists(Auditable::class);
    }

    /**
     * Installed, and the audits table has filament-ai's columns. Only a yes is remembered:
     * the migration may run while this process lives.
     */
    public static function ready(): bool
    {
        if (! self::installed()) {
            return false;
        }

        if (self::$ready) {
            return true;
        }

        try {
            return self::$ready = AuditColumns::present();
        } catch (Throwable) {
            return false;
        }
    }

    public static function forget(): void
    {
        self::$ready = false;
    }
}
