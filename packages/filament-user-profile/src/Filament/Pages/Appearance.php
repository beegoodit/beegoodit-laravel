<?php

namespace BeegoodIT\FilamentUserProfile\Filament\Pages;

use Filament\Pages\Page;
use Filament\Panel;

/**
 * The theme (light, dark, system), kept in the browser. Language, time zone and time format are on
 * filament-i18n's page "Language & region" (FilamentI18nPlugin).
 */
class Appearance extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-paint-brush';

    protected string $view = 'filament-user-profile::pages.appearance';

    protected static ?string $title = 'Appearance';

    protected static ?string $navigationLabel = 'Appearance';

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return __('filament-user-profile::messages.Appearance Settings');
    }

    // Navigation is enabled for the settings panel

    // This page is in a non-tenant panel, so isTenanted() is not needed

    public static function getSlug(?Panel $panel = null): string
    {
        return 'appearance';
    }

    // Routes are registered by the UserProfilePanelProvider

    public static function getUrl(array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?\Illuminate\Database\Eloquent\Model $tenant = null, bool $shouldGuessMissingParameters = false, ?string $configuration = null): string
    {
        // Use the user-profile panel (no tenant)
        $panel ??= 'me';

        return parent::getUrl($parameters, $isAbsolute, $panel);
    }

    public function getTitle(): string
    {
        return __('filament-user-profile::messages.Appearance Settings');
    }

    public function getHeading(): string
    {
        return __('filament-user-profile::messages.Appearance Settings');
    }

    public function getSubheading(): ?string
    {
        return null;
    }
}
