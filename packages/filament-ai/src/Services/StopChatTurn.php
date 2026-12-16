<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Services;

use BeegoodIT\FilamentAi\Agents\ShellAgent;
use BeegoodIT\FilamentAi\Models\Conversation;
use Generator;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\ConversationStore;
use Laravel\Ai\Files\File;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\Models\ConversationMessage;
use Traversable;

/**
 * Ends a running answer early and keeps the turn: the person's message, the
 * tool calls that ran and the text written so far.
 *
 * laravel/ai stores a turn that ends early only once the model finished a step;
 * a turn stopped before that is stored here.
 */
class StopChatTurn
{
    public function __construct(private readonly ConversationStore $store) {}

    /**
     * @param  Traversable<mixed>  $events  the running stream
     * @param  list<File>  $files
     * @param  string  $reply  the whole text streamed so far
     * @param  string  $stepReply  the part of it that belongs to the step that was running
     * @return string the conversation the turn is stored in
     */
    public function handle(Traversable $events, ShellAgent $agent, string $prompt, array $files, string $reply, string $stepReply): string
    {
        $answersBefore = $this->answers($agent->currentConversation());

        if ($events instanceof Generator) {
            try {
                $events->throw(new ChatTurnStopped);
            } catch (ChatTurnStopped) {
                // Expected: the stream reported it to laravel/ai and passed it on.
            }
        }

        $conversationId = $agent->currentConversation();
        $content = trim($reply."\n\n".__('filament-ai::ai.chat.stopped_notice'));

        if ($conversationId === null || $this->answers($conversationId) === $answersBefore) {
            return $this->store($agent, $prompt, $files, $content, $stepReply);
        }

        $answer = $this->latestAnswer($conversationId);

        if ($answer instanceof ConversationMessage) {
            $steps = $answer->steps ?? [];
            $last = $steps === [] ? null : $steps[array_key_last($steps)];

            if ($stepReply !== '' && ($last['content'] ?? null) !== $stepReply) {
                $steps[] = $this->step($stepReply);
            }

            $answer->forceFill(['content' => $content, 'steps' => $steps])->save();
        }

        return $conversationId;
    }

    /**
     * @param  list<File>  $files
     */
    private function store(ShellAgent $agent, string $prompt, array $files, string $content, string $stepReply): string
    {
        $participant = $agent->conversationParticipant() ?? $agent->user;
        $type = Conversation::participantType($participant);
        $key = Conversation::participantKey($participant);
        $conversationId = $agent->currentConversation()
            ?? $this->store->storeConversation($type, $key, Str::limit($prompt, 50, preserveWords: true));

        $agent->continue($conversationId, $participant);
        $this->store->storeUserMessage($conversationId, $type, $key, $agent::class, new UserMessage($prompt, $files));

        ConversationMessage::query()->create([
            'id' => (string) Str::uuid7(),
            'conversation_id' => $conversationId,
            'participant_type' => $type,
            'participant_id' => $key,
            'agent' => $agent::class,
            'role' => 'assistant',
            'content' => $content,
            'attachments' => [],
            'steps' => $stepReply === '' ? [] : [$this->step($stepReply)],
            'usage' => [],
            'meta' => [],
            'status' => 'completed',
        ]);

        return $conversationId;
    }

    /**
     * Text in the form laravel/ai reads back when the conversation goes on.
     *
     * @return array{content: string, tool_calls: list<mixed>, reasoning: string, replay_blocks: list<mixed>, provider_tool_calls: list<mixed>}
     */
    private function step(string $text): array
    {
        return ['content' => $text, 'tool_calls' => [], 'reasoning' => '', 'replay_blocks' => [], 'provider_tool_calls' => []];
    }

    private function answers(?string $conversationId): int
    {
        return $conversationId === null ? 0 : ConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->where('role', 'assistant')
            ->count();
    }

    private function latestAnswer(string $conversationId): ?ConversationMessage
    {
        return ConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->where('role', 'assistant')
            ->latest('id')
            ->first();
    }
}
