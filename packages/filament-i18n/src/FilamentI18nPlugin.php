<?php

namespace BeegoodIT\FilamentI18n;

use BeegoodIT\FilamentI18n\Filament\Pages\LanguageAndRegion;
use Filament\Contracts\Plugin;
use Filament\Panel;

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

    public function boot(Panel $panel): void {}
}
