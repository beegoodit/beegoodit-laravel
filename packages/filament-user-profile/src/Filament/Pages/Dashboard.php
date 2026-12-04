<?php

namespace BeegoodIT\FilamentUserProfile\Filament\Pages;

use Filament\Pages\Page;

class Dashboard extends Page
{
    /**
     * Render hook inside the card grid, after the package's own cards: other packages add
     * their card there (`FilamentView::registerRenderHook()`), without depending on this one.
     */
    public const CARDS_RENDER_HOOK = 'filament-user-profile::dashboard.cards.after';

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-home';

    protected string $view = 'filament-user-profile::pages.dashboard';

    protected static ?string $title = 'Dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = -10;

    public static function getNavigationLabel(): string
    {
        return __('filament-user-profile::messages.Dashboard');
    }

    public function getTitle(): string
    {
        return __('filament-user-profile::messages.Dashboard');
    }

    public static function getSlug(?\Filament\Panel $panel = null): string
    {
        return '/';
    }
}
