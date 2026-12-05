<?php

namespace BeegoodIT\FilamentI18n;

use BeegoodIT\FilamentI18n\Facades\FilamentI18n;
use BeegoodIT\FilamentI18n\Middleware\SetLocale;
use Filament\Schemas\Schema;
use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class FilamentI18nServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Merge config
        $this->mergeConfigFrom(__DIR__.'/../config/filament-i18n.php', 'filament-i18n');

        // Register facade singleton
        $this->app->singleton('filament-i18n', fn ($app): \BeegoodIT\FilamentI18n\I18nHelper => new I18nHelper);
    }

    public function boot(): void
    {
        // Load views
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'filament-i18n');

        // Load translations
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'filament-i18n');

        // Livewire updates (sorting, paging, polling) run only persistent middleware; without this
        // they fall back to the default locale and time zone.
        Livewire::addPersistentMiddleware([SetLocale::class]);

        // Dates in Filament show in the user's time zone (empty: the browser's). A function, so it is
        // asked on every render, Livewire updates included. An app that sets its own wins: app
        // providers boot after package providers.
        FilamentTimezone::set(fn (): string => $this->displayTimezone());

        // Dates in tables and infolists in the order of the user's language (`d.m.Y` in German), times
        // in their 12/24-hour choice. Functions, so a language change applies without a new boot.
        Table::configureUsing(fn (Table $table): Table => $table
            ->defaultDateDisplayFormat(fn (): string => FilamentI18n::dateFormat())
            ->defaultDateTimeDisplayFormat(fn (): string => FilamentI18n::dateTimeFormat())
            ->defaultTimeDisplayFormat(fn (): string => FilamentI18n::timeFormat()));
        Schema::configureUsing(fn (Schema $schema): Schema => $schema
            ->defaultDateDisplayFormat(fn (): string => FilamentI18n::dateFormat())
            ->defaultDateTimeDisplayFormat(fn (): string => FilamentI18n::dateTimeFormat())
            ->defaultTimeDisplayFormat(fn (): string => FilamentI18n::timeFormat()));

        // The browser's time zone, written by a small script on every panel page; plain, not encrypted.
        EncryptCookies::except([I18nHelper::TIMEZONE_COOKIE]);
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): string => view('filament-i18n::timezone-cookie')->render(),
        );

        // The time zone map with Leaflet bundled (`npm run build`), script and stylesheet loaded on
        // demand by the picker (x-load); `php artisan filament:assets` copies them to public/ (apps
        // run it through `filament:upgrade` after composer install).
        FilamentAsset::register([
            AlpineComponent::make('timezone-picker', __DIR__.'/../dist/components/timezone-picker.js'),
            Css::make('timezone-picker', __DIR__.'/../dist/components/timezone-picker.css')->loadedOnRequest(),
        ], 'beegoodit/filament-i18n');

        // Register Blade components
        Blade::componentNamespace('BeegoodIT\\FilamentI18n\\View\\Components', 'filament-i18n');

        // Publish config
        $this->publishes([
            __DIR__.'/../config/filament-i18n.php' => config_path('filament-i18n.php'),
        ], 'filament-i18n-config');

        // Publish migrations
        $this->publishes([
            __DIR__.'/../database/migrations/add_i18n_fields.php.stub' => database_path('migrations/'.date('Y_m_d_His').'_add_i18n_fields_to_users_table.php'),
        ], 'filament-i18n-migrations');

        // Publish translations
        $this->publishes([
            __DIR__.'/../resources/lang' => lang_path('vendor/filament-i18n'),
        ], 'filament-i18n-lang');

        // Publish the time zone map's region data (the picker fetches /data/timezones-tiny.geojson)
        $this->publishes([
            __DIR__.'/../public/data/timezones-tiny.geojson' => public_path('data/timezones-tiny.geojson'),
        ], 'filament-i18n-timezone-data');

        // Publish views
        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/filament-i18n'),
        ], 'filament-i18n-views');
    }

    private function displayTimezone(): string
    {
        $user = Auth::user();

        if (is_object($user) && method_exists($user, 'getTimezone')) {
            return $user->getTimezone();
        }

        return FilamentI18n::resolveTimezone(null);
    }
}
