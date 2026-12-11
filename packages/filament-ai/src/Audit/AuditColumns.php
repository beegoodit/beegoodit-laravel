<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The columns filament-ai adds to owen-it's audits table: whose AI tool call a
 * change came from, and when it was reverted.
 */
final class AuditColumns
{
    public const SOURCE = 'ai_source';

    public const CONVERSATION = 'ai_conversation_id';

    public const INVOCATION = 'ai_invocation_id';

    public const MCP_TOKEN = 'ai_mcp_token_id';

    public const TOOL = 'ai_tool';

    public const TOOL_CALL = 'ai_tool_call_id';

    public const PROVIDER = 'ai_provider';

    public const MODEL = 'ai_model';

    public const REVERTED_AT = 'ai_reverted_at';

    public static function table(): string
    {
        $table = config('audit.drivers.database.table');

        return is_string($table) && $table !== '' ? $table : 'audits';
    }

    /**
     * A column of an audit row as text; null when it is empty.
     */
    public static function text(Model $audit, string $column): ?string
    {
        $value = $audit->getAttribute($column);

        return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }

    public static function connection(): ?string
    {
        $connection = config('audit.drivers.database.connection');

        return is_string($connection) && $connection !== '' ? $connection : null;
    }

    /**
     * Adds the columns to a table that is being created (a host's own audits migration).
     */
    public static function add(Blueprint $table): void
    {
        foreach (self::definitions() as $column => $define) {
            $define($table, $column);
        }
    }

    /**
     * Adds the columns an existing audits table does not have yet. Does nothing without the table.
     */
    public static function addMissing(): void
    {
        $schema = Schema::connection(self::connection());
        $name = self::table();

        if (! $schema->hasTable($name)) {
            return;
        }

        $missing = array_filter(
            self::definitions(),
            fn (string $column): bool => ! $schema->hasColumn($name, $column),
            ARRAY_FILTER_USE_KEY,
        );

        if ($missing === []) {
            return;
        }

        $schema->table($name, function (Blueprint $table) use ($missing): void {
            foreach ($missing as $column => $define) {
                $define($table, $column);
            }
        });
    }

    public static function drop(): void
    {
        $schema = Schema::connection(self::connection());
        $name = self::table();

        if (! $schema->hasTable($name)) {
            return;
        }

        foreach (array_keys(self::definitions()) as $column) {
            if ($schema->hasColumn($name, $column)) {
                $schema->table($name, fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }

    public static function present(): bool
    {
        $schema = Schema::connection(self::connection());

        return $schema->hasTable(self::table()) && $schema->hasColumn(self::table(), self::SOURCE);
    }

    /**
     * @return array<string, callable(Blueprint, string): void>
     */
    private static function definitions(): array
    {
        $indexed = fn (int $length): callable => function (Blueprint $table, string $column) use ($length): void {
            $table->string($column, $length)->nullable()->index();
        };
        $plain = fn (int $length): callable => function (Blueprint $table, string $column) use ($length): void {
            $table->string($column, $length)->nullable();
        };

        return [
            self::SOURCE => $indexed(16),
            self::CONVERSATION => $indexed(36),
            self::INVOCATION => $indexed(64),
            self::MCP_TOKEN => $indexed(36),
            self::TOOL => $plain(191),
            self::TOOL_CALL => $indexed(191),
            self::PROVIDER => $plain(64),
            self::MODEL => $plain(191),
            self::REVERTED_AT => function (Blueprint $table, string $column): void {
                $table->timestamp($column)->nullable();
            },
        ];
    }
}
