<?php

namespace BeegoodIT\FilamentI18n\Tests\Feature;

use BeegoodIT\FilamentI18n\Filament\Forms\Components\TimezonePicker;
use BeegoodIT\FilamentI18n\Tests\TestCase;
use DateTimeImmutable;
use DateTimeZone;
use Filament\Support\Facades\FilamentAsset;

class TimezonePickerTest extends TestCase
{
    public function test_every_time_zone_can_be_chosen_without_the_map(): void
    {
        $offered = array_merge(...array_map('array_keys', array_values(TimezonePicker::make('timezone')->getTimezoneOptions())));

        foreach (DateTimeZone::listIdentifiers() as $identifier) {
            $this->assertContains($identifier, $offered);
        }

        $this->assertContains('Europe/Madrid', $offered);
        $this->assertContains('Asia/Kolkata', $offered);
        $this->assertContains('Etc/GMT-5', $offered);
    }

    public function test_the_list_is_grouped_by_region_in_the_users_language_and_shows_the_offset(): void
    {
        app()->setLocale('de');
        $options = TimezonePicker::make('timezone')->getTimezoneOptions();

        $this->assertArrayHasKey('Europa', $options);
        $this->assertArrayHasKey('Indischer Ozean', $options);
        $this->assertArrayHasKey('UTC-Abweichungen', $options);
        $this->assertSame('Kolkata, Indien ('.TimezonePicker::offsetLabel('Asia/Kolkata').')', $options['Asien']['Asia/Kolkata']);
    }

    public function test_typing_a_city_a_country_or_an_offset_finds_a_zone(): void
    {
        $picker = TimezonePicker::make('timezone');

        $this->assertTrue($picker->isSearchable());

        app()->setLocale('en');
        $this->assertSame('Punta Arenas, Chile', TimezonePicker::placeLabel('America/Punta_Arenas'));
        $this->assertSame('Singapore', TimezonePicker::placeLabel('Asia/Singapore'));

        app()->setLocale('de');
        $this->assertSame('Berlin, Deutschland', TimezonePicker::placeLabel('Europe/Berlin'));
        $this->assertSame('Buenos Aires, Argentinien', TimezonePicker::placeLabel('America/Argentina/Buenos_Aires'));
        $this->assertSame('UTC−5', $picker->getTimezoneOptions()['UTC-Abweichungen']['Etc/GMT+5']);
    }

    public function test_offsets_and_names_read_like_a_person_writes_them(): void
    {
        $winter = new DateTimeImmutable('2026-01-15 12:00:00 UTC');

        $this->assertSame('UTC+5:30', TimezonePicker::offsetLabel('Asia/Kolkata', $winter));
        $this->assertSame('UTC−5', TimezonePicker::offsetLabel('Etc/GMT+5', $winter));
        $this->assertSame('UTC+1', TimezonePicker::offsetLabel('Europe/Berlin', $winter));
        $this->assertSame('UTC±0', TimezonePicker::offsetLabel('UTC', $winter));
        $this->assertSame('Buenos Aires, Argentina', TimezonePicker::cityLabel('America/Argentina/Buenos_Aires'));
        $this->assertSame('Port of Spain', TimezonePicker::cityLabel('America/Port_of_Spain'));
    }

    public function test_every_region_of_the_map_is_a_valid_choice_unless_the_server_does_not_know_its_zone(): void
    {
        $regions = json_decode((string) file_get_contents(__DIR__.'/../../public/data/timezones-tiny.geojson'), true);
        $valid = TimezonePicker::identifiers();
        $known = DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC);

        foreach ($regions['features'] as $feature) {
            $identifier = $feature['properties']['tzid'];

            // The map's zero-offset sea regions are chosen as "UTC"; a zone newer than the server's data is not offered.
            if (in_array($identifier, ['Etc/UTC', 'Etc/GMT'], true) || ! in_array($identifier, $known, true)) {
                continue;
            }

            $this->assertContains($identifier, $valid, $identifier);
        }
    }

    public function test_the_map_loads_nothing_from_outside_the_app(): void
    {
        $dist = __DIR__.'/../../dist/components/';
        $built = file_get_contents($dist.'timezone-picker.js').file_get_contents($dist.'timezone-picker.css');
        $view = (string) file_get_contents(__DIR__.'/../../resources/views/components/timezone-map.blade.php');

        preg_match_all('#https?://[^\s"\'`)]+#', (string) $built, $urls);
        $this->assertSame([], array_values(array_filter(
            array_unique($urls[0]),
            fn (string $url): bool => ! str_starts_with($url, 'http://www.w3.org/2000/svg') && ! str_starts_with($url, 'https://leafletjs.com'),
        )));

        foreach (['unpkg.com', 'tile.openstreetmap.org', 'cdn.'] as $outside) {
            $this->assertStringNotContainsString($outside, (string) $built);
            $this->assertStringNotContainsString($outside, $view);
        }

        $this->assertStringContainsString('timezone-picker.css', FilamentAsset::getStyleHref('timezone-picker', 'beegoodit/filament-i18n'));
        $this->assertStringContainsString('x-load-css', $view);
    }
}
