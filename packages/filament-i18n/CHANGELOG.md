# Changelog

All notable changes to `filament-i18n` will be documented in this file.

## [Unreleased]

### Changed
- The time zone picker no longer loads anything from outside the app: Leaflet is bundled (`npm run build`, see the README) instead of loaded from unpkg.com, and the map has no OpenStreetMap tiles. The regions are drawn on their own (equirectangular), with land and sea told apart, a strip of UTC offsets above the map, a few city names, the current offset and local time in each region's tooltip, colours for dark mode, and the credit for the region data.
- `TimezonePicker` is a **searchable Filament select** with every time zone, grouped by region (translated), each labelled with city, country (with PHP's intl extension, in the user's language) and current offset, so typing a city, a country or an offset ("Chile", "+5:30") finds it; on every screen size. The map is shown below it (`belowContent`) and follows its state. Before, small screens got ten hard-coded zones and larger screens only the map, which a keyboard or screen reader could not use. The map stays as a second way to choose, kept in step with the select, and is hidden from screen readers.
- The sea regions (`Etc/GMT-5` and so on) are valid choices; before, clicking one failed validation. `TimezonePicker` validates its own values (`TimezonePicker::identifiers()`).
- The language and time format fields of the page have translated labels for screen readers (they read "Locale" and "Time format" before).
- Leaflet's stylesheet is a Filament asset loaded on demand (`Css::make('timezone-picker')->loadedOnRequest()`); apps run `php artisan filament:assets`.

### Changed
- Empty `locale` and `timezone` mean **automatic** (the browser's); the migration stub makes both nullable. Apps upgrade with their own migration (see the README).
- `getLocale()` and `getTimezone()` resolve the user's choice, else the browser's, else the app's.

### Added
- `automatic_locale` and `automatic_timezone` config (default `true`): turned off, the page "Language & region" does not offer "Automatic (browser)" for that setting and always saves a chosen value.
- A "Language & region" card on filament-user-profile's `/me` dashboard, added by `FilamentI18nPlugin` through that dashboard's render hook (no dependency on filament-user-profile).
- `FilamentI18nPlugin` with the page "Language & region" (language, time zone, time format; Automatic for language and time zone). The time zone map (`TimezonePicker`), its GeoJSON data (publish tag `filament-i18n-timezone-data`) and the translations moved here from `filament-user-profile`.
- Filament's display time zone is set by the package (`FilamentTimezone::set()`): the user's choice, else the browser's (cookie `filament_i18n_timezone`, written by a script on every panel page), else `fallback_timezone` / `app.timezone`.
- `fallback_timezone` config.
- `SetLocale` takes the browser's language (`Accept-Language`) before the app's.
- Dates in Filament tables and infolists in the order of the language (`d.m.Y` in German; `resources/lang/*/formats.php`), times in the user's 12/24-hour choice. `FilamentI18n::dateFormat()`, `timeFormat()`, `dateTimeFormat()`.

### Fixed
- The time zone map loads when it appears after a Livewire update (the Automatic switch turned off): its script is now an Alpine component loaded on demand (`x-load`), and Leaflet is loaded by it. Apps publish it with `php artisan filament:assets` (part of `filament:upgrade`).
- `SetLocale` is persistent Livewire middleware, so sorting, paging and polling keep the user's language.

### Added
- Initial release
- `HasI18nPreferences` trait with locale, timezone, time_format
- `SetLocale` middleware for automatic locale switching
- Time formatting methods (12h/24h)
- Translations (EN, DE)
- Migration stub for adding fields to users table


