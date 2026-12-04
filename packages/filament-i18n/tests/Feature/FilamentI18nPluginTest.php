<?php

namespace BeegoodIT\FilamentI18n\Tests\Feature;

use BeegoodIT\FilamentI18n\Filament\Forms\Components\TimezonePicker;
use BeegoodIT\FilamentI18n\Filament\Pages\LanguageAndRegion;
use BeegoodIT\FilamentI18n\FilamentI18nPlugin;
use BeegoodIT\FilamentI18n\Tests\TestCase;
use Filament\Panel;

class FilamentI18nPluginTest extends TestCase
{
    public function test_the_plugin_adds_the_language_and_region_page(): void
    {
        $panel = Panel::make()->id('me')->plugin(FilamentI18nPlugin::make());

        FilamentI18nPlugin::make()->register($panel);

        $this->assertContains(LanguageAndRegion::class, $panel->getPages());
        $this->assertSame('language-and-region', LanguageAndRegion::getSlug());
    }

    public function test_the_time_zone_map_and_its_texts_come_from_this_package(): void
    {
        $this->assertSame('filament-i18n::components.timezone-picker', TimezonePicker::make('timezone')->getView());
        $this->assertTrue(view()->exists('filament-i18n::components.timezone-picker'));
        $this->assertTrue(view()->exists('filament-i18n::pages.language-and-region'));
        $this->assertFileExists(__DIR__.'/../../public/data/timezones-tiny.geojson');

        app()->setLocale('de');
        $this->assertSame('Sprache & Region', __('filament-i18n::messages.language_and_region'));
        $this->assertSame('Automatisch (Browser)', __('filament-i18n::messages.automatic_browser'));
    }
}
