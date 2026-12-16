<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Tests;

use BeegoodIT\FilamentAi\Agents\ShellAgent;
use BeegoodIT\FilamentAi\Audit\TrackToolCalls;
use BeegoodIT\FilamentAi\Capabilities\CapabilityDefinition;
use BeegoodIT\FilamentAi\Capabilities\CapabilityRegistry;
use BeegoodIT\FilamentAi\Services\PersistSettings;
use BeegoodIT\FilamentAi\Services\PromptService;
use BeegoodIT\FilamentAi\Services\StopChatTurn;
use BeegoodIT\FilamentAi\Services\ToolContext;
use BeegoodIT\FilamentAi\Support\ChatMode;
use BeegoodIT\FilamentAi\Tests\Support\StubCapabilityProvider;
use BeegoodIT\FilamentAi\Tests\Support\StubWriteTool;
use Illuminate\Support\Facades\Event;
use Laravel\Ai\Contracts\ConversationStore;
use Laravel\Ai\Models\ConversationMessage;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Streaming\Events\StreamStart;
use Laravel\Ai\Streaming\Events\TextDelta;
use PHPUnit\Framework\Attributes\Test;

class StopChatTurnTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['ai.conversations.generate_title' => false]);
        $this->app->make(CapabilityRegistry::class)->register(new StubCapabilityProvider(
            id: 'cms',
            capabilities: [new CapabilityDefinition('write', 'Write', null, true, false, [StubWriteTool::class])],
        ));
        app(PersistSettings::class)->save([
            'enabled' => true,
            'provider' => 'anthropic',
            'model' => null,
            'api_key' => 'key',
            'capabilities' => ['cms' => ['write' => true]],
        ]);
    }

    #[Test]
    public function a_new_chat_stopped_in_its_first_sentence_is_kept(): void
    {
        ShellAgent::fake(['one two three four']);
        $service = app(PromptService::class);

        $id = $this->streamUntil($service, 'Count', 'one two');

        $this->assertSame($id, $service->storedConversationId());
        $messages = ConversationMessage::query()->where('conversation_id', $id)->orderBy('id')->get();
        $this->assertSame(['user', 'assistant'], $messages->pluck('role')->all());
        $this->assertSame(['Count', "one two\n\n(Stopped by user.)"], $messages->pluck('content')->all());
    }

    #[Test]
    public function the_tool_calls_before_the_stop_are_kept_and_the_model_reads_the_partial_answer_later(): void
    {
        ShellAgent::fake([new ToolCall('call-1', 'StubWriteTool', []), 'All done now']);
        $service = app(PromptService::class);

        $id = $this->streamUntil($service, 'Write it', 'All');

        $answer = ConversationMessage::query()->where('conversation_id', $id)->where('role', 'assistant')->sole();
        $this->assertSame("All\n\n(Stopped by user.)", $answer->content);
        $this->assertSame(['call-1'], array_column($answer->tool_calls, 'id'));
        $history = app(ConversationStore::class)->getLatestConversationMessages($id, 100);
        $this->assertSame('All', $history->last()->content);
    }

    #[Test]
    public function stopping_in_an_existing_chat_adds_to_it(): void
    {
        ShellAgent::fake(['one two', 'three four']);
        $first = $this->streamUntil(app(PromptService::class), 'Count', 'one');

        $second = $this->streamUntil(app(PromptService::class), 'Go on', 'three', $first);

        $this->assertSame($first, $second);
        $this->assertSame(
            ['Count', "one\n\n(Stopped by user.)", 'Go on', "three\n\n(Stopped by user.)"],
            ConversationMessage::query()->where('conversation_id', $first)->orderBy('id')->pluck('content')->all(),
        );
    }

    #[Test]
    public function with_the_model_on_auto_the_context_names_the_model_that_was_asked(): void
    {
        Event::subscribe(TrackToolCalls::class);
        ShellAgent::fake(['Hello']);

        foreach (app(PromptService::class)->stream($this->user(), 'Hi', mode: ChatMode::Agent) as $event) {
            unset($event);
        }

        $this->assertSame('anthropic', app(ToolContext::class)->provider);
        $this->assertNotEmpty(app(ToolContext::class)->model);
    }

    /**
     * Streams the answer, stops it once the running step wrote this text, and returns the conversation.
     */
    private function streamUntil(PromptService $service, string $prompt, string $text, ?string $conversationId = null): string
    {
        $events = $service->stream($this->user(), $prompt, $conversationId, mode: ChatMode::Agent)->getIterator();
        $step = '';

        foreach ($events as $event) {
            $step = $event instanceof StreamStart ? '' : $step;
            $step .= $event instanceof TextDelta ? $event->delta : '';

            if ($step === $text) {
                return app(StopChatTurn::class)->handle($events, $service->agent(), $prompt, [], $step, $step);
            }
        }

        $this->fail('The answer ended before it was stopped.');
    }

    private function user(): User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : $this->actingAsUser();
    }
}
