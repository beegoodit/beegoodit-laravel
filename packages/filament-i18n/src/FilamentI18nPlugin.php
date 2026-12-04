<?php

namespace BeegoodIT\FilamentI18n;

use BeegoodIT\FilamentI18n\Filament\Pages\LanguageAndRegion;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\Support\Facades\FilamentView;

/**
 * Adds the page "Language & region" to a panel (usually the user's Me panel).
 *
 * The display time zone, the browser's time zone cookie and the language on Livewire updates
 * are not part of the plugin: the service provider sets them for every panel.
 */
class FilamentI18nPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'filament-i18n';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([LanguageAndRegion::class]);
    }

    /**
     * The render hook of filament-user-profile's dashboard cards; by name, so this package does
     * not depend on that one. Without that dashboard the hook is never rendered.
     */
    public const USER_PROFILE_CARDS_HOOK = 'filament-user-profile::dashboard.cards.after';

    public function boot(Panel $panel): void
    {
        FilamentView::registerRenderHook(
            self::USER_PROFILE_CARDS_HOOK,
            fn (): string => view('filament-i18n::dashboard-card')->render(),
        );
    }
}
