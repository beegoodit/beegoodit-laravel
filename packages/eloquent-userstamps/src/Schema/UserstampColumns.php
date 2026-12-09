<?php

declare(strict_types=1);

namespace BeegoodIT\EloquentUserstamps\Schema;

use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ForeignIdColumnDefinition;
use InvalidArgumentException;
use ReflectionProperty;

/**
 * The two userstamp columns of a table, as `$table->userstamps()` returns them.
 *
 * Without anything chained a stamp is a note: no foreign key, and it may name
 * a user who no longer exists. `constrained()` adds a foreign key to the
 * host's users table.
 */
final readonly class UserstampColumns
{
    public const CREATED_BY = 'created_by_id';

    public const UPDATED_BY = 'updated_by_id';

    public const TYPE_NUMERIC = 'numeric';

    public const TYPE_UUID = 'uuid';

    public const TYPE_ULID = 'ulid';

    private function __construct(private Blueprint $blueprint) {}

    /**
     * Adds both columns, nullable. Without a type they take the type of the host's user key.
     */
    public static function add(Blueprint $blueprint, ?string $type = null): self
    {
        foreach ([self::CREATED_BY, self::UPDATED_BY] as $column) {
            self::column($blueprint, $column, $type)->nullable();
        }

        return new self($blueprint);
    }

    /**
     * The model the stamps point at: the host's user model.
     *
     * @return class-string<Model>
     */
    public static function userModel(): string
    {
        $model = config('auth.providers.users.model');

        if (! is_string($model) || ! is_subclass_of($model, Model::class)) {
            throw new InvalidArgumentException('Userstamps need the host\'s user model (auth.providers.users.model).');
        }

        return $model;
    }

    /**
     * Adds a foreign key per column to the host's users table. Deleting a user
     * that a stamp names is then refused, unless another choice is chained;
     * {@see \BeegoodIT\EloquentUserstamps\Userstamps::forget()} empties a user's stamps first.
     *
     * @param  array{string, string}|null  $indexNames  names for the two keys (created by, updated by), where the default names do not fit
     */
    public function constrained(?string $table = null, ?string $column = null, ?array $indexNames = null): UserstampForeignKeys
    {
        [$createdByName, $updatedByName] = $indexNames ?? [null, null];

        if ($table === null || $column === null) {
            $user = new (self::userModel());
            $table ??= $user->getTable();
            $column ??= $user->getKeyName();
        }

        return new UserstampForeignKeys(
            $this->blueprint->foreign(self::CREATED_BY, $createdByName)->references($column)->on($table),
            $this->blueprint->foreign(self::UPDATED_BY, $updatedByName)->references($column)->on($table),
        );
    }

    /**
     * Removes both columns, with their foreign keys if they have any.
     */
    public static function drop(Blueprint $blueprint): void
    {
        // The table's own connection: a migration may run on another one than the default.
        // A Blueprint keeps it without a getter.
        $connection = (new ReflectionProperty(Blueprint::class, 'connection'))->getValue($blueprint);
        assert($connection instanceof Connection);

        $foreignKeys = $connection->getSchemaBuilder()->getForeignKeys($blueprint->getTable());

        foreach (self::foreignKeysToDrop($foreignKeys) as $foreignKey) {
            $blueprint->dropForeign($foreignKey);
        }

        $blueprint->dropColumn([self::CREATED_BY, self::UPDATED_BY]);
    }

    /**
     * Which of a table's foreign keys belong to the stamps, and what each is
     * dropped by: its name, or its column where the database does not name its
     * keys (SQLite).
     *
     * @param  list<array{name: string|null, columns: list<string>}>  $foreignKeys  as `Schema::getForeignKeys()` returns them
     * @return list<string|list<string>>
     */
    public static function foreignKeysToDrop(array $foreignKeys): array
    {
        $drop = [];

        foreach ($foreignKeys as $foreignKey) {
            if (count($foreignKey['columns']) === 1 && in_array($foreignKey['columns'][0], [self::CREATED_BY, self::UPDATED_BY], true)) {
                $drop[] = $foreignKey['name'] ?? $foreignKey['columns'];
            }
        }

        return $drop;
    }

    private static function column(Blueprint $blueprint, string $column, ?string $type): ForeignIdColumnDefinition
    {
        return match ($type) {
            null => $blueprint->foreignIdFor(self::userModel(), $column),
            self::TYPE_NUMERIC => $blueprint->foreignId($column),
            self::TYPE_UUID => $blueprint->foreignUuid($column),
            self::TYPE_ULID => $blueprint->foreignUlid($column),
            default => throw new InvalidArgumentException("Unknown userstamp column type [{$type}]."),
        };
    }
}
