<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Filament\Concerns;

use BeegoodIT\FilamentAi\Audit\AiChanges;
use BeegoodIT\FilamentAi\Filament\Pages\Assistant;
use BeegoodIT\FilamentAi\Http\Controllers\StopAnswerController;
use BeegoodIT\FilamentAi\Models\Conversation;
use BeegoodIT\FilamentAi\Services\AccessService;
use BeegoodIT\FilamentAi\Services\ChatAttachmentMapper;
use BeegoodIT\FilamentAi\Services\ChatTurnCancellation;
use BeegoodIT\FilamentAi\Services\ConversationHistoryService;
use BeegoodIT\FilamentAi\Services\ConversationTenantService;
use BeegoodIT\FilamentAi\Services\PromptService;
use BeegoodIT\FilamentAi\Services\ProviderErrorPresenter;
use BeegoodIT\FilamentAi\Services\StopChatTurn;
use BeegoodIT\FilamentAi\Services\ToolContext;
use BeegoodIT\FilamentAi\Support\ChatMarkdown;
use BeegoodIT\FilamentAi\Support\ChatMode;
use BeegoodIT\FilamentAi\Support\ChatModels;
use BeegoodIT\FilamentAi\Support\FilamentAi;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\VerticalAlignment;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Files\File;
use Laravel\Ai\Streaming\Events\StreamStart;
use Laravel\Ai\Streaming\Events\TextDelta;
use Livewire\Attributes\Locked;
use Throwable;

trait InteractsWithChat
{
    use InteractsWithAiChanges;

    public string $prompt = '';

    public string $chatMode = 'ask';

    public string $chatModel = '';

    public ?string $conversationId = null;

    public ?string $conversationTitle = null;

    public ?string $conversationCreatedAt = null;

    public ?string $conversationUpdatedAt = null;

    /** @var list<array{role: string, content: string, attachments?: list<array{name: string, type: string, path: string, disk: string}>}> */
    public array $messages = [];

    public string $streamingReply = '';

    #[Locked]
    public ?string $activeTurnId = null;

    /** @var list<string> */
    public array $attachments = [];

    /** @var array<string, string> The names the files had when they were chosen, by where they are stored. */
    public array $attachmentNames = [];

    public int $attachmentUploadKey = 0;

    public function initializeAiChat(AccessService $access, ?ConversationHistoryService $history = null): void
    {
        abort_unless($access->canUseAssistant(), 403);

        $this->activeTurnId = (string) Str::uuid();
        $this->chatMode = ChatMode::tryFromConfig()->value;
        $this->chatModel = $this->resolveInitialChatModel();

        if ($this->conversationId !== null && $history !== null) {
            $conversation = $history->findAccessible($this->conversationId);

            if ($conversation === null) {
                abort(404);
            }

            $this->messages = $history->toUiMessages($conversation);
            $this->chatMode = $conversation->chatMode()->value;
            $this->syncConversationMeta($conversation);
        } else {
            $this->syncConversationMeta(null);
        }
    }

    public function chatHeading(): string
    {
        if (filled($this->conversationTitle)) {
            return (string) $this->conversationTitle;
        }

        return __('filament-ai::ai.chat.new_chat');
    }

    /**
     * @return list<array{name: string, path: string}>
     */
    public function conversationAttachments(): array
    {
        $items = [];

        foreach ($this->messages as $message) {
            foreach ($message['attachments'] ?? [] as $attachment) {
                if (! is_array($attachment)) {
                    continue;
                }

                $name = (string) ($attachment['name'] ?? basename((string) ($attachment['path'] ?? '')));

                if ($name === '') {
                    continue;
                }

                $items[] = [
                    'name' => $name,
                    'path' => (string) ($attachment['path'] ?? ''),
                ];
            }
        }

        return $items;
    }

    public function form(Schema $schema): Schema
    {
        $mapper = app(ChatAttachmentMapper::class);
        $maxFiles = (int) config('filament-ai.attachments.max_files', 10);
        $maxSizeKb = (int) config('filament-ai.attachments.max_size_kb', 25600);
        $directory = $mapper->directory();

        return $schema
            ->components([
                Flex::make([
                    Textarea::make('prompt')
                        ->hiddenLabel()
                        ->placeholder(__('filament-ai::ai.chat.prompt_placeholder'))
                        ->rows(1)
                        ->autosize()
                        ->extraInputAttributes([
                            'x-on:keydown.ctrl.enter.prevent' => '$event.target.closest(\'form\').requestSubmit()',
                            'x-on:keydown.meta.enter.prevent' => '$event.target.closest(\'form\').requestSubmit()',
                        ])
                        ->extraFieldWrapperAttributes([
                            'class' => 'filament-ai-composer-prompt min-w-0 flex-1',
                        ]),
                    FileUpload::make('attachments')
                        ->hiddenLabel()
                        ->multiple()
                        ->maxFiles($maxFiles)
                        ->maxSize($maxSizeKb)
                        ->disk($mapper->disk())
                        ->directory($directory)
                        ->visibility('private')
                        ->storeFiles()
                        ->storeFileNamesIn('attachmentNames')
                        ->placeholder($this->attachmentsIdleLabel())
                        ->imagePreviewHeight('72')
                        ->itemPanelAspectRatio('1:1')
                        ->grow(false)
                        ->extraFieldWrapperAttributes(fn (): array => [
                            'class' => 'filament-ai-composer-attachments',
                            'wire:key' => 'filament-ai-attachments-'.$this->attachmentUploadKey,
                        ]),
                ])
                    ->extraAttributes([
                        'class' => 'filament-ai-composer-input-row w-full',
                    ]),
                Flex::make([
                    Flex::make([
                        Select::make('chatMode')
                            ->hiddenLabel()
                            ->options([
                                ChatMode::Ask->value => __('filament-ai::ai.chat.modes.ask'),
                                ChatMode::Plan->value => __('filament-ai::ai.chat.modes.plan'),
                                ChatMode::Agent->value => __('filament-ai::ai.chat.modes.agent'),
                            ])
                            ->selectablePlaceholder(false)
                            ->native(false)
                            ->position('top')
                            ->live()
                            ->afterStateUpdated(function (?string $state): void {
                                $this->persistChatMode($state);
                            })
                            ->grow(false)
                            ->extraFieldWrapperAttributes([
                                'class' => 'w-auto',
                            ]),
                        Select::make('chatModel')
                            ->hiddenLabel()
                            ->options(fn (): array => ChatModels::selectOptions($this->chatModel, $this->chatProvider()))
                            ->allowHtml()
                            ->searchable()
                            ->selectablePlaceholder(false)
                            ->native(false)
                            ->position('top')
                            ->wrapOptionLabels(false)
                            ->live()
                            ->afterStateUpdated(function (?string $state): void {
                                $this->persistChatModel($state);
                            })
                            ->grow(false)
                            ->extraFieldWrapperAttributes([
                                'class' => 'filament-ai-composer-model',
                            ]),
                    ])
                        ->verticalAlignment(VerticalAlignment::Center)
                        ->grow(false)
                        ->extraAttributes([
                            'class' => 'filament-ai-composer-controls gap-2',
                        ]),
                    SchemaView::make('filament-ai::pages.partials.chat-send-button')
                        ->grow(false),
                ])
                    ->alignment(Alignment::Between)
                    ->verticalAlignment(VerticalAlignment::Center)
                    ->extraAttributes([
                        'class' => 'w-full',
                    ]),
            ]);
    }

    public function sendMessage(
        PromptService $promptService,
        ConversationTenantService $tenantService,
        ChatAttachmentMapper $attachmentMapper,
        ChatTurnCancellation $turnCancellation,
        ProviderErrorPresenter $errorPresenter,
    ): void {
        // Known to the browser before the message is sent: while an answer runs, Stop only knows the page as it was
        // then. The next message gets another one, also when this one is refused: a stop for it must not linger.
        $turnId = $this->activeTurnId ?? (string) Str::uuid();
        $this->activeTurnId = (string) Str::uuid();

        $message = trim($this->prompt);
        $attachmentPaths = $this->persistAndCollectAttachmentPaths();
        $attachmentNames = $this->attachmentNames;
        $this->attachmentNames = [];

        if ($message === '' && $attachmentPaths === []) {
            Notification::make()
                ->title(__('filament-ai::ai.chat.send_empty_title'))
                ->warning()
                ->send();

            return;
        }

        if (! $tenantService->tenantMatchesCurrent($this->conversationId)) {
            Notification::make()
                ->title(__('filament-ai::ai.chat.tenant_mismatch_title'))
                ->body(__('filament-ai::ai.chat.tenant_mismatch_body'))
                ->danger()
                ->send();

            return;
        }

        $mode = ChatMode::tryFrom($this->chatMode) ?? ChatMode::tryFromConfig();
        $files = $attachmentMapper->fromStoragePaths($attachmentPaths, $attachmentNames);
        $uiAttachments = array_map(function ($file) use ($attachmentMapper): array {
            $array = method_exists($file, 'toArray') ? $file->toArray() : [];

            return [
                'name' => (string) ($array['name'] ?? 'file'),
                'type' => (string) ($array['type'] ?? 'stored-document'),
                'path' => (string) ($array['path'] ?? ''),
                'disk' => (string) ($array['disk'] ?? $attachmentMapper->disk()),
            ];
        }, $files);

        $promptForModel = $message !== '' ? $message : __('filament-ai::ai.chat.attachments_only_prompt');
        $attachmentContext = $attachmentMapper->promptContextBlock($uiAttachments);

        if ($attachmentContext !== '') {
            $promptForModel = trim($promptForModel."\n\n".$attachmentContext);
        }

        $this->messages[] = [
            'role' => 'user',
            'content' => $message,
            'attachments' => $uiAttachments,
        ];
        $this->clearComposer($mode);
        $this->streamingReply = '';

        $user = auth()->user();

        if ($user === null) {
            return;
        }

        if ($this->conversationId !== null) {
            $tenantService->ensureTenantScope($this->conversationId, $user);
            $tenantService->ensureMode($this->conversationId, $user, $mode);
        }

        app()->instance(
            ToolContext::class,
            ToolContext::fromRequest($this->conversationId, $mode),
        );

        $turnCancellation->begin($turnId, $user->getAuthIdentifier());

        try {
            $content = config('filament-ai.chat.streaming', true)
                ? $this->streamReply($promptService, $turnCancellation, $turnId, $user, $promptForModel, $files, $mode)
                : (string) $promptService->prompt(
                    $user,
                    $promptForModel,
                    $this->conversationId,
                    $files,
                    $mode,
                    $this->resolvedChatModel(),
                );
            $this->adoptStoredConversation($promptService, $tenantService, $user, $mode);

            $this->messages[] = [
                'role' => 'assistant',
                'content' => $content,
                'attachments' => [],
            ];

            $this->refreshConversationMeta();
        } catch (Throwable $exception) {
            // Tools may have changed records before the answer failed: their changes belong to the stored conversation.
            $this->adoptStoredConversation($promptService, $tenantService, $user, $mode);

            Notification::make()
                ->title(__('filament-ai::ai.chat.errors.title'))
                ->body($errorPresenter->present($exception))
                ->danger()
                ->send();

            $this->messages[] = [
                'role' => 'assistant',
                'content' => $errorPresenter->present($exception),
                'attachments' => [],
            ];
        } finally {
            $turnCancellation->forget($turnId);
            $this->streamingReply = '';
        }

        if ($this->shouldRedirectToChatAfterMessage() && $this->conversationId !== null) {
            $this->redirectToConversation($this->conversationId);
        }
    }

    /**
     * Shows the answer while it is written, until it ends or the person stops it.
     *
     * @param  list<File>  $files
     */
    private function streamReply(
        PromptService $promptService,
        ChatTurnCancellation $turnCancellation,
        string $turnId,
        Authenticatable $user,
        string $prompt,
        array $files,
        ChatMode $mode,
    ): string {
        $events = $promptService
            ->stream($user, $prompt, $this->conversationId, $files, $mode, $this->resolvedChatModel())
            ->getIterator();
        $stepReply = '';

        foreach ($events as $event) {
            if ($event instanceof StreamStart) {
                $stepReply = '';
            }

            if ($event instanceof TextDelta) {
                $stepReply .= $event->delta;
                $this->streamingReply .= $event->delta;

                if (method_exists($this, 'stream')) {
                    $this->stream(
                        to: 'streamingReply',
                        content: ChatMarkdown::toHtml($this->streamingReply),
                        replace: true,
                    );
                }
            }

            $agent = $promptService->agent();

            if ($agent !== null && $turnCancellation->shouldStop($turnId)) {
                app(StopChatTurn::class)->handle($events, $agent, $prompt, $files, $this->streamingReply, $stepReply);

                Notification::make()
                    ->title(__('filament-ai::ai.chat.stop_title'))
                    ->warning()
                    ->send();

                return trim($this->streamingReply."\n\n".__('filament-ai::ai.chat.stopped_notice'));
            }
        }

        return $this->streamingReply;
    }

    /**
     * Takes over the conversation the turn was stored in, however it ended, and links the turn's changes to it.
     */
    private function adoptStoredConversation(
        PromptService $promptService,
        ConversationTenantService $tenantService,
        Authenticatable $user,
        ChatMode $mode,
    ): void {
        $this->conversationId = $promptService->storedConversationId() ?? $this->conversationId;

        if ($this->conversationId === null) {
            return;
        }

        app(AiChanges::class)->linkConversation(app(ToolContext::class)->invocationId, $this->conversationId);
        $tenantService->ensureTenantScope($this->conversationId, $user);
        $tenantService->ensureMode($this->conversationId, $user, $mode);
    }

    /**
     * Where the Stop button sends the turn it is to stop ({@see StopAnswerController}).
     */
    public function stopAnswerUrl(): string
    {
        $tenant = Filament::getTenant();

        return route(
            Assistant::getRouteName().'.stop',
            $tenant instanceof Model ? ['tenant' => $tenant] : [],
            absolute: false,
        );
    }

    protected function persistChatMode(?string $state): void
    {
        $mode = ChatMode::tryFrom((string) $state) ?? ChatMode::tryFromConfig();
        $this->chatMode = $mode->value;

        $user = auth()->user();

        if ($user === null || $this->conversationId === null) {
            return;
        }

        app(ConversationTenantService::class)->ensureMode($this->conversationId, $user, $mode);
    }

    protected function persistChatModel(?string $state): void
    {
        $this->chatModel = ChatModels::normalize($state);

        $settings = FilamentAi::settingsModel()::forCurrentTenant();

        if ($settings === null) {
            return;
        }

        $settings->model = ChatModels::toStored($this->chatModel);
        $settings->save();
    }

    protected function resolveInitialChatModel(): string
    {
        $settings = FilamentAi::settingsModel()::forCurrentTenant();
        $fromSettings = $settings?->model;

        if (filled($fromSettings) && ! ChatModels::belongsToAnotherProvider((string) $fromSettings, $settings->provider)) {
            return ChatModels::normalize((string) $fromSettings);
        }

        $fallback = config('filament-ai.default_model');

        if (filled($fallback) && ! ChatModels::belongsToAnotherProvider((string) $fallback, $this->chatProvider())) {
            return ChatModels::normalize((string) $fallback);
        }

        return ChatModels::Auto;
    }

    protected function chatProvider(): Lab|string|null
    {
        return FilamentAi::settingsModel()::forCurrentTenant()?->provider ?? config('filament-ai.default_provider', 'openai');
    }

    protected function resolvedChatModel(): ?string
    {
        return ChatModels::toStored($this->chatModel);
    }

    protected function refreshConversationMeta(): void
    {
        if ($this->conversationId === null) {
            $this->syncConversationMeta(null);

            return;
        }

        $conversation = app(ConversationHistoryService::class)->findAccessible($this->conversationId);

        $this->syncConversationMeta($conversation);
    }

    protected function syncConversationMeta(?Conversation $conversation): void
    {
        if ($conversation === null) {
            $this->conversationTitle = null;
            $this->conversationCreatedAt = null;
            $this->conversationUpdatedAt = null;

            return;
        }

        $title = trim((string) $conversation->title);
        $this->conversationTitle = $title !== '' ? $title : null;
        $this->conversationCreatedAt = $conversation->created_at?->toIso8601String();
        $this->conversationUpdatedAt = $conversation->updated_at?->toIso8601String();
    }

    protected function clearComposer(ChatMode $mode): void
    {
        $this->prompt = '';
        $this->attachments = [];
        $this->attachmentUploadKey++;
        $this->chatMode = $mode->value;
    }

    /**
     * Filament only moves Livewire temp uploads onto disk during form dehydrate.
     * Call that explicitly so Send can pass real storage paths to the agent.
     *
     * Composer fields bind directly on this Livewire page (no form statePath), so
     * read `$this->attachments` after save — do not call getRawState() (empty state
     * path → data_get($this, '') → ActionNotResolvableException).
     *
     * @return list<string>
     */
    protected function persistAndCollectAttachmentPaths(): array
    {
        foreach ($this->form->getFlatComponents(withHidden: true) as $component) {
            if ($component instanceof FileUpload) {
                $component->saveUploadedFiles();
            }
        }

        $paths = array_values(array_filter(
            Arr::wrap($this->attachments),
            fn (mixed $path): bool => is_string($path) && $path !== '',
        ));

        $this->attachments = [];

        return $paths;
    }

    protected function attachmentsIdleLabel(): string
    {
        $browseLabel = e(__('filament-ai::ai.chat.attachments_browse'));

        return <<<HTML
<span class="filepond--label-action filament-ai-file-upload-browse" aria-label="{$browseLabel}" title="{$browseLabel}">
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true" class="filament-ai-file-upload-browse-icon">
<path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
</svg>
</span>
HTML;
    }

    protected function shouldRedirectToChatAfterMessage(): bool
    {
        return false;
    }

    protected function redirectToConversation(string $conversationId): void
    {
        //
    }
}
