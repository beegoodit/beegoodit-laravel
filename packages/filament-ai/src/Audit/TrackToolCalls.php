<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit;

use BeegoodIT\FilamentAi\Agents\ShellAgent;
use BeegoodIT\FilamentAi\Services\ToolContext;
use Illuminate\Contracts\Events\Dispatcher;
use Laravel\Ai\Events\InvokingTool;
use Laravel\Ai\Events\StartingStep;
use Laravel\Ai\Events\ToolFailed;
use Laravel\Ai\Events\ToolInvoked;

/**
 * Opens the AI audit context while the assistant's chat runs a tool, so every
 * change the tool saves is recorded as the AI's.
 */
class TrackToolCalls
{
    public function __construct(private readonly AiAuditContext $audit) {}

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(StartingStep::class, [self::class, 'rememberModel']);
        $events->listen(InvokingTool::class, [self::class, 'begin']);
        $events->listen(ToolInvoked::class, [self::class, 'end']);
        $events->listen(ToolFailed::class, [self::class, 'end']);
    }

    /**
     * The provider and model that are really asked: with "Auto" the chat does not know the model,
     * and a failover changes both.
     */
    public function rememberModel(StartingStep $event): void
    {
        if (! $event->agent instanceof ShellAgent) {
            return;
        }

        $context = app(ToolContext::class);
        $context->provider = $event->provider->name();
        $context->model = $event->model;
    }

    public function begin(InvokingTool $event): void
    {
        if (! $event->agent instanceof ShellAgent) {
            return;
        }

        $context = app(ToolContext::class);
        $context->invocationId = $event->invocationId;

        $this->audit->begin([
            'source' => AiAuditContext::SOURCE_CHAT,
            'conversation_id' => $context->conversationId,
            'invocation_id' => $event->invocationId,
            'tool' => class_basename($event->tool),
            'tool_call_id' => $event->toolInvocationId,
            'provider' => $context->provider,
            'model' => $context->model,
        ]);
    }

    public function end(ToolInvoked|ToolFailed $event): void
    {
        if ($event->agent instanceof ShellAgent) {
            $this->audit->end();
        }
    }
}
