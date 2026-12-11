<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The audit rows the AI's tool calls caused, read from owen-it's audits table.
 *
 * @phpstan-type AiChangeGroup array{
 *     tool_call_id: string,
 *     tool: string,
 *     at: Carbon|null,
 *     audits: Collection<int, Model>,
 *     open: int,
 * }
 */
class AiChanges
{
    /**
     * @return class-string<Model>
     */
    public static function auditModel(): string
    {
        $model = config('audit.implementation');

        if (! is_string($model) || ! is_subclass_of($model, Model::class)) {
            throw new \LogicException('The audit model (audit.implementation) is not configured.');
        }

        return $model;
    }

    /**
     * Changes of AI tool calls; the rows a revert wrote are left out.
     *
     * @return Builder<Model>
     */
    public function query(): Builder
    {
        return self::auditModel()::query()
            ->whereIn(AuditColumns::SOURCE, [AiAuditContext::SOURCE_CHAT, AiAuditContext::SOURCE_MCP]);
    }

    /**
     * @return Builder<Model>
     */
    public function forConversation(string $conversationId): Builder
    {
        return $this->query()->where(AuditColumns::CONVERSATION, $conversationId);
    }

    /**
     * @return Builder<Model>
     */
    public function forMcpToken(int|string $tokenId): Builder
    {
        return $this->query()->where(AuditColumns::MCP_TOKEN, (string) $tokenId);
    }

    /**
     * The newest changes, grouped by tool call, newest call first.
     *
     * @param  Builder<Model>  $query
     * @return list<AiChangeGroup>
     */
    public function groups(Builder $query, int $limit = 200): array
    {
        /** @var array<string, AiChangeGroup> $groups */
        $groups = [];

        foreach ($query->clone()->latest('id')->limit($limit)->get() as $audit) {
            $callId = AuditColumns::text($audit, AuditColumns::TOOL_CALL) ?? 'audit-'.AuditColumns::text($audit, $audit->getKeyName());
            $createdAt = $audit->getAttribute('created_at');
            $groups[$callId] ??= [
                'tool_call_id' => $callId,
                'tool' => Str::headline(AuditColumns::text($audit, AuditColumns::TOOL) ?? ''),
                'at' => $createdAt instanceof Carbon ? $createdAt : null,
                'audits' => new Collection([]),
                'open' => 0,
            ];
            $groups[$callId]['audits']->push($audit);
            $groups[$callId]['open'] += $audit->getAttribute(AuditColumns::REVERTED_AT) === null ? 1 : 0;
        }

        return array_values($groups);
    }

    /**
     * A new conversation gets its id only after its first answer: the rows of that turn are linked afterwards.
     */
    public function linkConversation(?string $invocationId, ?string $conversationId): void
    {
        if (! AuditAvailability::installed() || blank($invocationId) || blank($conversationId)) {
            return;
        }

        self::auditModel()::query()
            ->where(AuditColumns::INVOCATION, $invocationId)
            ->whereNull(AuditColumns::CONVERSATION)
            ->update([AuditColumns::CONVERSATION => $conversationId]);
    }
}
