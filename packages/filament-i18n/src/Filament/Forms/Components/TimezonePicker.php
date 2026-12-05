<?php

namespace BeegoodIT\FilamentI18n\Filament\Forms\Components;

use DateTimeImmutable;
use DateTimeZone;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\View;
use Locale;

/**
 * A time zone picker: Filament's searchable select with every time zone, grouped by region, each
 * labelled with its city, country and current offset ("Punta Arenas, Chile (UTC−3)"), so typing a
 * city, a country or an offset finds it. Below it, on larger screens, a map of the time zone regions
 * (Leaflet, bundled; region data published to public/data/) as a second way to choose. Nothing is
 * loaded from outside the app.
 */
class TimezonePicker extends Select
{
    public const string REGIONS_PATH = 'data/timezones-tiny.geojson';

    /**
     * Credit for the region data: simplified boundaries of timezone-boundary-builder, derived
     * from OpenStreetMap (ODbL).
     */
    public const string ATTRIBUTION = 'Time zones: <a href="https://github.com/evansiroky/timezone-boundary-builder" target="_blank" rel="noopener">timezone-boundary-builder</a>, © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors';

    private const array REGIONS = ['Africa', 'America', 'Antarctica', 'Arctic', 'Asia', 'Atlantic', 'Australia', 'Europe', 'Indian', 'Pacific'];

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->options(fn (TimezonePicker $component): array => $component->getTimezoneOptions())
            ->searchable()
            ->placeholder(fn (): string => __('filament-i18n::messages.select_timezone'))
            ->in(static::identifiers())
            ->belowContent(fn (TimezonePicker $component): View => $component->map());
    }

    /**
     * The map below the select, bound to the same state.
     */
    public function map(): View
    {
        // Content below a field is an inline row; without grow() the map shrinks to its content.
        return View::make('filament-i18n::components.timezone-map')->grow()->viewData([
            'statePath' => $this->getStatePath(),
            'regionsUrl' => $this->getRegionsUrl(),
            'attribution' => self::ATTRIBUTION,
            'twelveHourClock' => $this->usesTwelveHourClock(),
            'offered' => ['UTC', ...static::identifiers()],
        ]);
    }

    /**
     * Every time zone the picker offers: PHP's list plus the UTC offsets of the sea regions
     * (`Etc/GMT-5` is UTC+5).
     *
     * @return list<string>
     */
    public static function identifiers(): array
    {
        return [...DateTimeZone::listIdentifiers(), ...self::offsetIdentifiers()];
    }

    /**
     * @return array<string, array<string, string>> region label => [identifier => label]
     */
    public function getTimezoneOptions(): array
    {
        $now = new DateTimeImmutable('now');
        $groups = [];

        foreach (DateTimeZone::listIdentifiers() as $identifier) {
            $region = strstr($identifier, '/', true) ?: '';

            if (! in_array($region, self::REGIONS, true)) {
                continue;
            }

            $groups[$region][$identifier] = self::placeLabel($identifier).' ('.self::offsetLabel($identifier, $now).')';
        }

        $options = [];

        foreach (self::REGIONS as $region) {
            if (! isset($groups[$region])) {
                continue;
            }

            asort($groups[$region], SORT_NATURAL | SORT_FLAG_CASE);
            $options[__('filament-i18n::messages.timezone_regions.'.$region)] = $groups[$region];
        }

        $offsets = ['UTC' => 'UTC'];

        foreach (self::offsetIdentifiers() as $identifier) {
            $offsets[$identifier] = self::offsetLabel($identifier, $now);
        }

        $options[__('filament-i18n::messages.timezone_regions.offsets')] = $offsets;

        return $options;
    }

    /**
     * The signed-in user's saved choice of a 12-hour clock, for the times the map shows.
     */
    public function usesTwelveHourClock(): bool
    {
        $user = auth()->user();

        return is_object($user) && method_exists($user, 'prefers12HourFormat') && (bool) $user->prefers12HourFormat();
    }

    public function getRegionsUrl(): string
    {
        return asset(self::REGIONS_PATH);
    }

    /**
     * The city and, where PHP's intl extension is there, the country in the current language:
     * "Punta Arenas, Chile", "Berlin, Deutschland". A country named like its city is left out.
     */
    public static function placeLabel(string $identifier): string
    {
        $country = self::countryName($identifier);

        if ($country === null) {
            return self::cityLabel($identifier);
        }

        // "America/Argentina/Buenos_Aires": the middle part is the country in English; the translated one replaces it.
        $city = str_replace('_', ' ', substr((string) strrchr('/'.$identifier, '/'), 1));

        return str_contains($city, $country) ? $city : $city.', '.$country;
    }

    private static function countryName(string $identifier): ?string
    {
        if (! class_exists(Locale::class)) {
            return null;
        }

        $code = (new DateTimeZone($identifier))->getLocation()['country_code'] ?? '??';

        if ($code === '??' || $code === '') {
            return null;
        }

        $name = Locale::getDisplayRegion('-'.$code, app()->getLocale());

        return $name === '' || $name === $code ? null : $name;
    }

    /**
     * "Berlin", "Buenos Aires, Argentina", "Port of Spain".
     */
    public static function cityLabel(string $identifier): string
    {
        $parts = explode('/', str_replace('_', ' ', $identifier));
        array_shift($parts);

        return implode(', ', array_reverse($parts));
    }

    /**
     * "UTC+5:30", "UTC−3", "UTC±0".
     */
    public static function offsetLabel(string $identifier, ?DateTimeImmutable $at = null): string
    {
        $seconds = (new DateTimeZone($identifier))->getOffset($at ?? new DateTimeImmutable('now'));

        if ($seconds === 0) {
            return 'UTC±0';
        }

        $sign = $seconds > 0 ? '+' : '−';
        $hours = intdiv(abs($seconds), 3600);
        $minutes = intdiv(abs($seconds) % 3600, 60);

        return 'UTC'.$sign.$hours.($minutes > 0 ? sprintf(':%02d', $minutes) : '');
    }

    /**
     * @return list<string> `Etc/GMT+12` … `Etc/GMT-12`, west to east (POSIX signs are inverted)
     */
    private static function offsetIdentifiers(): array
    {
        $identifiers = [];

        foreach (range(-12, 12) as $hours) {
            if ($hours === 0) {
                continue;
            }

            $identifiers[] = 'Etc/GMT'.($hours > 0 ? '-' : '+').abs($hours);
        }

        return $identifiers;
    }
}
