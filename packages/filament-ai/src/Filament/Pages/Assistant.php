<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Filament\Pages;

use BeegoodIT\FilamentAi\Filament\Concerns\InteractsWithChat;
use BeegoodIT\FilamentAi\Http\Controllers\StopAnswerController;
use BeegoodIT\FilamentAi\Services\AccessService;
use BeegoodIT\FilamentAi\Services\ConversationHistoryService;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Route;

class Assistant extends Page implements HasForms
{
    use InteractsWithChat;
    use InteractsWithForms {
        InteractsWithChat::form insteadof InteractsWithForms;
    }

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'ai/assistant';

    protected string $view = 'filament-ai::pages.assistant';

    protected Width|string|null $maxContentWidth = Width::Full;

    public static function canAccess(): bool
    {
        return app(AccessService::class)->canUseAssistant();
    }

    /**
     * The page, and the address its Stop button calls. `$configuration` is Filament 5's; 4 has no such parameter.
     */
    public static function routes(Panel $panel, mixed $configuration = null): void
    {
        parent::routes($panel, $configuration);

        Route::post(static::getRoutePath($panel).'/stop', StopAnswerController::class)
            ->middleware(static::getRouteMiddleware($panel))
            ->name(static::getRelativeRouteName($panel).'.stop');
    }

    public function mount(AccessService $access, ConversationHistoryService $history): void
    {
        $conversationId = request()->query('conversation');

        if (is_string($conversationId) && $conversationId !== '') {
            if ($history->findAccessible($conversationId) === null) {
                abort(404);
            }

            $this->redirect(ChatConversation::getUrl(['conversation' => $conversationId]));

            return;
        }

        $this->initializeAiChat($access);
    }

    public function getTitle(): string|Htmlable
    {
        return $this->chatHeading();
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    protected function shouldRedirectToChatAfterMessage(): bool
    {
        return $this->conversationId !== null;
    }

    protected function redirectToConversation(string $conversationId): void
    {
        $this->redirect(ChatConversation::getUrl(['conversation' => $conversationId]));
    }
}
