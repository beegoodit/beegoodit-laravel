<?php

declare(strict_types=1);

namespace BeegoodIT\EloquentUserstamps;

use BeegoodIT\EloquentUserstamps\Schema\UserstampColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * What an app does with a user's stamps when the user goes away.
 */
final class Userstamps
{
    /**
     * Empties every stamp that names this user, in all tables of the
     * connection that have the stamp columns. An app's user deletion calls it
     * before deleting the user; with `constrained()` the deletion is refused
     * otherwise.
     *
     * The rows are updated in the database directly: no model events fire and
     * `updated_at` stays. Run it in the transaction that deletes the user.
     *
     * @param  string|null  $connection  the user's own connection by default
     * @return int the number of stamps emptied
     */
    public static function forget(Model $user, ?string $connection = null): int
    {
        $database = DB::connection($connection ?? $user->getConnectionName());
        $schema = $database->getSchemaBuilder();
        $keyType = $schema->getColumnType($user->getTable(), $user->getKeyName());
        $prefix = $database->getTablePrefix();
        $emptied = 0;

        foreach ($schema->getTables($schema->getCurrentSchemaName()) as $table) {
            $name = $prefix === '' ? $table['name'] : Str::after($table['name'], $prefix);

            foreach ([UserstampColumns::CREATED_BY, UserstampColumns::UPDATED_BY] as $column) {
                // A column of another type than the user's key (a forced type) cannot name this user.
                if (! $schema->hasColumn($name, $column) || $schema->getColumnType($name, $column) !== $keyType) {
                    continue;
                }

                $emptied += $database->table($name)->where($column, $user->getKey())->update([$column => null]);
            }
        }

        return $emptied;
    }
}
