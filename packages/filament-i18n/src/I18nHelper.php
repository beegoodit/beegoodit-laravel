<?php

namespace BeegoodIT\FilamentI18n;

use Closure;
use Illuminate\Http\Request;

/**
 * Helper class for internationalization utilities.
 */
class I18nHelper
{
    /**
     * Get the list of available locale codes.
     *
     * @return array<string>
     */
    public function availableLocales(): array
    {
        return config('filament-i18n.available_locales', ['en']);
    }

    /**
     * Get locale options for form selects/radios.
     * Returns an array of locale code => native name.
     *
     * @return array<string, string>
     */
    public function localeOptions(): array
    {
        $available = $this->availableLocales();
        $allLocales = config('filament-i18n.locales', []);
        $options = [];

        foreach ($available as $locale) {
            if (isset($allLocales[$locale])) {
                $options[$locale] = $allLocales[$locale]['native'];
            } else {
                // Fallback to locale code if not in metadata
                $options[$locale] = strtoupper($locale);
            }
        }

        return $options;
    }

    /**
     * Get locale options with flags for display.
     * Returns an array of locale code => "flag native_name".
     *
     * @return array<string, string>
     */
    public function localeOptionsWithFlags(): array
    {
        $available = $this->availableLocales();
        $allLocales = config('filament-i18n.locales', []);
        $options = [];

        foreach ($available as $locale) {
            if (isset($allLocales[$locale])) {
                $meta = $allLocales[$locale];
                $options[$locale] = $meta['flag'].' '.$meta['native'];
            } else {
                $options[$locale] = strtoupper($locale);
            }
        }

        return $options;
    }

    /**
     * Get full metadata for a specific locale.
     *
     * @return array{native: string, flag: string, rtl: bool}|null
     */
    public function localeMetadata(string $locale): ?array
    {
        return config("filament-i18n.locales.{$locale}");
    }

    /**
     * Check if a locale code is valid (in available locales).
     */
    public function isValidLocale(string $locale): bool
    {
        return in_array($locale, $this->availableLocales(), true);
    }

    /**
     * Check if a locale is right-to-left.
     */
    public function isRtl(string $locale): bool
    {
        $meta = $this->localeMetadata($locale);

        return $meta['rtl'] ?? false;
    }

    /**
     * Get the native name for a locale.
     */
    public function nativeName(string $locale): string
    {
        $meta = $this->localeMetadata($locale);

        return $meta['native'] ?? strtoupper($locale);
    }

    /**
     * Get the flag emoji for a locale.
     */
    public function flag(string $locale): string
    {
        $meta = $this->localeMetadata($locale);

        return $meta['flag'] ?? '';
    }

    public function withLocale(string $locale, Closure $callback): void
    {
        $previousLocale = app()->getLocale();
        app()->setLocale($locale);
        $callback();
        app()->setLocale($previousLocale);
    }

    /**
     * The cookie the browser's time zone is kept in (see the `timezone-cookie` view).
     */
    public const TIMEZONE_COOKIE = 'filament_i18n_timezone';

    public function isValidTimezone(?string $timezone): bool
    {
        return is_string($timezone) && in_array($timezone, timezone_identifiers_list(), true);
    }

    /**
     * The time zone shown before the browser's is known (first page load, queue jobs, mails).
     */
    public function fallbackTimezone(): string
    {
        $timezone = config('filament-i18n.fallback_timezone');

        return $this->isValidTimezone($timezone) ? $timezone : (string) config('app.timezone', 'UTC');
    }

    /**
     * The browser's time zone from its cookie, if the request has a valid one.
     */
    public function browserTimezone(?Request $request = null): ?string
    {
        $timezone = ($request ?? request())->cookie(self::TIMEZONE_COOKIE);

        return is_string($timezone) && $this->isValidTimezone($timezone) ? $timezone : null;
    }

    /**
     * The browser's language from `Accept-Language`, if it matches one of the available locales.
     */
    public function browserLocale(?Request $request = null): ?string
    {
        $available = $this->availableLocales();

        foreach (($request ?? request())->getLanguages() as $language) {
            $primary = strtolower(strtok(str_replace('_', '-', $language), '-') ?: '');

            if (in_array($primary, $available, true)) {
                return $primary;
            }
        }

        return null;
    }

    /**
     * The time zone to show: the user's choice, else the browser's, else the fallback.
     */
    public function resolveTimezone(?string $chosen, ?Request $request = null): string
    {
        if ($this->isValidTimezone($chosen)) {
            return $chosen;
        }

        return $this->browserTimezone($request) ?? $this->fallbackTimezone();
    }

    /**
     * The language to use: the user's choice, else the browser's, else the app's.
     */
    public function resolveLocale(?string $chosen, ?Request $request = null): string
    {
        if (is_string($chosen) && $this->isValidLocale($chosen)) {
            return $chosen;
        }

        return $this->browserLocale($request) ?? (string) config('app.locale', 'en');
    }

    /**
     * The date format of the current language (PHP `date()` letters), e.g. `d.m.Y` in German.
     */
    public function dateFormat(): string
    {
        return __('filament-i18n::formats.date');
    }

    /**
     * The time format of the user's choice (12 or 24 hours), with seconds as Filament's default.
     */
    public function timeFormat(): string
    {
        return $this->prefers12HourTime() ? 'g:i:s A' : 'H:i:s';
    }

    public function dateTimeFormat(): string
    {
        return $this->dateFormat().' '.$this->timeFormat();
    }

    private function prefers12HourTime(): bool
    {
        $user = auth()->user();

        return is_object($user) && method_exists($user, 'prefers12HourFormat') && $user->prefers12HourFormat();
    }
}
