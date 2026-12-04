<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Services;

use BeegoodIT\FilamentAi\Models\Conversation;
use BeegoodIT\FilamentAi\Models\McpToken;
use BeegoodIT\FilamentAi\Support\FilamentAi;
use BeegoodIT\FilamentAi\Support\SubjectScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Deletes what filament-ai keeps about an account that is being deleted.
 *
 * Call it from the app's account deletion, inside its transaction:
 * - {@see forSubject()} for a Team (or a User in a personal panel): its AI settings with
 *   the API key, the conversations held in its scope and its MCP tokens.
 * - {@see forParticipant()} for a User: the conversations they had in any scope and the
 *   MCP tokens they created.
 *
 * Conversations are deleted one by one through the model, so their messages and the
 * stored chat attachment files go with them.
 */
class DataDeletion
{
    public function forSubject(Model $subject): void
    {
        $this->deleteConversations(SubjectScope::apply(Conversation::query(), $subject));

        SubjectScope::apply(McpToken::query(), $subject)->delete();
        SubjectScope::apply(FilamentAi::settings(), $subject)->delete();
    }

    public function forParticipant(Model $user): void
    {
        $this->deleteConversations(Conversation::query()->forParticipant($user));

        McpToken::query()->where('created_by_user_id', (string) $user->getKey())->delete();
    }

    /**
     * @param  Builder<Conversation>  $conversations
     */
    private function deleteConversations(Builder $conversations): void
    {
        $conversations->each(fn (Conversation $conversation): ?bool => $conversation->delete());
    }
}
