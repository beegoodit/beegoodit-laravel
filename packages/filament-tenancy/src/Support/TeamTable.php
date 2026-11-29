<?php

namespace BeegoodIT\FilamentTenancy\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * The table of the app's Team model (`filament-tenancy.team_model`).
 */
final class TeamTable
{
    /** @var array<string, bool> */
    private static array $columnExists = [];

    public static function name(): string
    {
        return self::nameFor(config('filament-tenancy.team_model'));
    }

    /**
     * Falls back to `teams` when the class is not a usable model (for example
     * before the app has created its Team model).
     */
    public static function nameFor(mixed $teamModel): string
    {
        if (! is_string($teamModel) || ! class_exists($teamModel) || ! is_subclass_of($teamModel, Model::class)) {
            return 'teams';
        }

        return (new $teamModel)->getTable();
    }

    /**
     * Whether the Team table of the given model has the column. Unknown (no
     * database, not a concrete model) counts as yes, so nothing is hidden by mistake.
     */
    public static function hasColumn(mixed $teamModel, string $column): bool
    {
        if (! is_string($teamModel) || ! class_exists($teamModel) || ! is_subclass_of($teamModel, Model::class)) {
            return true;
        }

        $table = (new $teamModel)->getTable();

        try {
            return self::$columnExists[$table.'.'.$column] ??= Schema::hasColumn($table, $column);
        } catch (\Throwable) {
            return true;
        }
    }

    public static function forgetColumns(): void
    {
        self::$columnExists = [];
    }
}
