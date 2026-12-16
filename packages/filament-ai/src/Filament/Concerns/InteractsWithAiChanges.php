<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Filament\Concerns;

use BeegoodIT\FilamentAi\Audit\AiChanges;
use BeegoodIT\FilamentAi\Audit\AuditAvailability;
use BeegoodIT\FilamentAi\Audit\AuditColumns;
use BeegoodIT\FilamentAi\Audit\RecordDescriber;
use BeegoodIT\FilamentAi\Audit\RevertAiChanges;
use BeegoodIT\FilamentAi\Services\ConversationHistoryService;
use Filament\Actions\Action;
use Filament\Support\Enums\Size;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The chat's "Changes" section: what the AI changed in this conversation, by
 * tool call, and the buttons that take a tool call or all of it back.
 *
 * Needs `$conversationId` of the chat (see {@see InteractsWithChat}).
 */
trait InteractsWithAiChanges
{
    use NotifiesAboutRevert;

    /** How many records of one tool call the sidebar names before "and N more". */
    public const AI_CHANGES_SHOWN_PER_CALL = 5;

    public function aiChangesRecorded(): bool
    {
        return AuditAvailability::ready();
    }

    /**
     * The conversation id is a Livewire property a client can change: its changes are shown and
     * reverted only for a conversation the person may open.
     */
    protected function canSeeAiChanges(): bool
    {
        return $this->conversationId !== null
            && $this->aiChangesRecorded()
            && app(ConversationHistoryService::class)->findAccessible($this->conversationId) !== null;
    }

    /**
     * @return list<array{
     *     tool_call_id: string,
     *     tool: string,
     *     at: Carbon|null,
     *     count: int,
     *     open: int,
     *     records: list<array{label: string, url: string|null, event: string, reverted: bool}>,
     * }>
     */
    public function aiChangeGroups(): array
    {
        if (! $this->canSeeAiChanges()) {
            return [];
        }

        $changes = app(AiChanges::class);
        $describer = app(RecordDescriber::class);

        return array_map(fn (array $group): array => [
            'tool_call_id' => $group['tool_call_id'],
            'tool' => $group['tool'],
            'at' => $group['at'],
            'count' => $group['audits']->count(),
            'open' => $group['open'],
            'records' => $group['audits']
                ->take(self::AI_CHANGES_SHOWN_PER_CALL)
                ->map(fn (Model $audit): array => $describer->describe($audit) + [
                    'event' => (string) $audit->getAttribute('event'),
                    'reverted' => $audit->getAttribute(AuditColumns::REVERTED_AT) !== null,
                ])
                ->values()
                ->all(),
        ], $changes->groups($changes->forConversation($this->conversationId)));
    }

    /**
     * Whether anything is left to revert, also beyond the changes the sidebar lists.
     */
    public function hasAiChangesToRevert(): bool
    {
        return $this->aiChangesToRevert([])?->whereNull(AuditColumns::REVERTED_AT)->exists() ?? false;
    }

    /**
     * Takes back one tool call (argument `toolCall`) or, without it, everything the AI changed in this conversation.
     */
    public function revertAiChangesAction(): Action
    {
        return Action::make('revertAiChanges')
            ->label(fn (array $arguments): string => filled($arguments['toolCall'] ?? null)
                ? __('filament-ai::ai.audit.revert')
                : __('filament-ai::ai.audit.revert_all'))
            ->link()
            ->size(Size::Small)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => filled($arguments['toolCall'] ?? null)
                ? __('filament-ai::ai.audit.revert_heading')
                : __('filament-ai::ai.audit.revert_all_heading'))
            ->modalDescription(fn (array $arguments): string => trans_choice(
                'filament-ai::ai.audit.revert_description',
                $count = $this->aiChangesToRevert($arguments)?->whereNull(AuditColumns::REVERTED_AT)->count() ?? 0,
                ['count' => $count],
            ))
            ->action(function (array $arguments): void {
                $audits = $this->aiChangesToRevert($arguments);
                $user = auth()->user();

                if (! $audits instanceof Builder || $user === null) {
                    return;
                }

                $this->notifyAboutRevert(app(RevertAiChanges::class)->handle($audits, $user));
            });
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return Builder<Model>|null
     */
    protected function aiChangesToRevert(array $arguments): ?Builder
    {
        if (! $this->canSeeAiChanges()) {
            return null;
        }

        $audits = app(AiChanges::class)->forConversation($this->conversationId);
        $toolCall = $arguments['toolCall'] ?? null;

        return is_string($toolCall) && $toolCall !== ''
            ? $audits->where(AuditColumns::TOOL_CALL, $toolCall)
            : $audits;
    }
}
