<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Services;

use BeegoodIT\FilamentAi\Models\Conversation;
use BeegoodIT\FilamentAi\Support\ChatMode;
use BeegoodIT\FilamentAi\Support\FilamentAi;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Request-scoped context for AI tools (owner + actor + mode).
 *
 * The owner is `subjectType` (morph class) + `tenantId` (its key). A host with
 * more than one owner type must read both: ids can repeat across types.
 *
 * Soft-deps may read `siteId` (alias of tenantId) after TallCMS pack-sync.
 */
class ToolContext
{
    public int|string|null $tenantId = null;

    /** @var int|string|null Soft-dep alias of tenantId */
    public int|string|null $siteId = null;

    /** Morph class of the owner whose key is {@see $tenantId}. */
    public ?string $subjectType = null;

    public ?Authenticatable $user = null;

    public ?string $conversationId = null;

    public ChatMode $mode = ChatMode::Ask;

    /** Provider and model of the running chat turn, for the audit; unknown over MCP. */
    public ?string $provider = null;

    public ?string $model = null;

    /** The running chat turn's id at laravel/ai, once a tool ran in it. */
    public ?string $invocationId = null;

    public function __construct(
        int|string|null $tenantId = null,
        ?Authenticatable $user = null,
        ?string $conversationId = null,
        ChatMode $mode = ChatMode::Ask,
        ?string $subjectType = null,
    ) {
        $this->tenantId = $tenantId;
        $this->siteId = $tenantId;
        $this->subjectType = $subjectType;
        $this->user = $user;
        $this->conversationId = $conversationId;
        $this->mode = $mode;
    }

    public static function fromRequest(?string $conversationId = null, ?ChatMode $mode = null): self
    {
        [$tenantId, $subjectType] = self::resolveOwner($conversationId);

        return new self(
            tenantId: $tenantId,
            user: auth()->user(),
            conversationId: $conversationId,
            mode: $mode ?? self::resolveMode($conversationId),
            subjectType: $subjectType,
        );
    }

    public function bind(int|string|null $tenantId = null, ?Authenticatable $user = null, ?string $conversationId = null, ?ChatMode $mode = null, ?string $subjectType = null): void
    {
        $current = FilamentAi::subject();
        $resolved = $tenantId ?? $current?->getKey();
        $this->tenantId = $resolved;
        $this->siteId = $resolved;
        $this->subjectType = $subjectType ?? self::typeIfSameOwner($current, $resolved);
        $this->user = $user ?? auth()->user();
        $this->conversationId = $conversationId;
        if ($mode !== null) {
            $this->mode = $mode;
        }
    }

    public function clear(): void
    {
        $this->tenantId = null;
        $this->siteId = null;
        $this->subjectType = null;
        $this->user = null;
        $this->conversationId = null;
        $this->mode = ChatMode::Ask;
        $this->provider = null;
        $this->model = null;
        $this->invocationId = null;
    }

    public function tenantId(): int|string|null
    {
        return $this->tenantId;
    }

    public function user(): ?Authenticatable
    {
        return $this->user;
    }

    public function conversationId(): ?string
    {
        return $this->conversationId;
    }

    public function setConversationId(?string $conversationId): void
    {
        $this->conversationId = $conversationId;
    }

    public static function resolveTenantId(?string $conversationId): int|string|null
    {
        return self::resolveOwner($conversationId)[0];
    }

    /**
     * Owner of the conversation, or the current owner when the conversation has none yet.
     *
     * @return array{0: int|string|null, 1: string|null} key, morph class
     */
    public static function resolveOwner(?string $conversationId): array
    {
        if ($conversationId !== null && $conversationId !== '' && self::conversationTenantColumnAvailable('subject_id')) {
            $conversation = Conversation::query()->find($conversationId);

            if ($conversation !== null && $conversation->subjectKey() !== null) {
                return [$conversation->subjectKey(), $conversation->subjectType()];
            }
        }

        $current = FilamentAi::subject();

        return [$current?->getKey(), $current?->getMorphClass()];
    }

    /**
     * The current owner's type, but only when the given key is that owner's key.
     */
    private static function typeIfSameOwner(?Model $current, int|string|null $key): ?string
    {
        if ($current === null || $key === null || (string) $current->getKey() !== (string) $key) {
            return null;
        }

        return $current->getMorphClass();
    }

    public static function resolveMode(?string $conversationId): ChatMode
    {
        if ($conversationId !== null && $conversationId !== '') {
            $conversation = Conversation::query()->find($conversationId);

            if ($conversation !== null) {
                return $conversation->chatMode();
            }
        }

        return ChatMode::Agent;
    }

    protected static function conversationTenantColumnAvailable(string $column): bool
    {
        $table = config('ai.conversations.tables.conversations', 'agent_conversations');

        try {
            return Schema::hasTable($table) && Schema::hasColumn($table, $column);
        } catch (\Throwable) {
            return false;
        }
    }
}
