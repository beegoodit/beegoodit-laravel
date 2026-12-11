<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit;

/**
 * Which AI tool call is running right now, for the audit's resolvers.
 *
 * Set around every tool call (chat and MCP) and around a revert; empty while a
 * person works. Nested calls stack, the innermost one counts.
 *
 * @phpstan-type AiAuditValues array{
 *     source?: string|null,
 *     conversation_id?: string|null,
 *     invocation_id?: string|null,
 *     mcp_token_id?: string|null,
 *     tool?: string|null,
 *     tool_call_id?: string|null,
 *     provider?: string|null,
 *     model?: string|null,
 * }
 */
class AiAuditContext
{
    public const SOURCE_CHAT = 'chat';

    public const SOURCE_MCP = 'mcp';

    public const SOURCE_REVERT = 'revert';

    /** @var list<AiAuditValues> */
    private array $stack = [];

    /**
     * @param  AiAuditValues  $values
     */
    public function begin(array $values): void
    {
        $this->stack[] = $values;
    }

    public function end(): void
    {
        array_pop($this->stack);
    }

    /**
     * @template TReturn
     *
     * @param  AiAuditValues  $values
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function run(array $values, callable $callback): mixed
    {
        $this->begin($values);

        try {
            return $callback();
        } finally {
            $this->end();
        }
    }

    public function active(): bool
    {
        return $this->stack !== [];
    }

    public function value(string $key): ?string
    {
        if ($this->stack === []) {
            return null;
        }

        $value = $this->stack[array_key_last($this->stack)][$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
