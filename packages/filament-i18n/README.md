# BeeGoodIT Filament I18n

User internationalization preferences for Filament applications: locale, timezone, and time format (12/24h).

## Installation

```bash
composer require beegoodit/filament-i18n
```

> [!TIP]
> **Monorepo / Local Path Repositories**:
> If you are installing this as a dependency of another package (like `filament-user-profile`) in a monorepo setup, you may need to explicitly add it to your root `composer.json` to ensure the service provider is properly discovered.

## Setup

### 1. Publish Migrations

```bash
php artisan vendor:publish --tag=filament-i18n-migrations
php artisan migrate
```

This adds to the `users` table:
- `locale` (varchar, nullable)
- `timezone` (varchar, nullable)
- `time_format` (varchar, default '24h')

Empty `locale` or `timezone` means **automatic**: the browser's language and time zone. A value is the user's own choice (Appearance page of `filament-user-profile`).

**Upgrading an app** whose columns are not nullable: a migration makes both nullable and sets the old defaults to empty, e.g. `timezone` `UTC` and `Europe/Berlin`, and `locale` the old default language. Nobody can tell those from a choice, and on automatic the browser gives the same or a better value.

### 2. Add Trait to User Model

```php
use BeeGoodIT\FilamentI18n\Models\Concerns\HasI18nPreferences;

class User extends Authenticatable
{
    use HasI18nPreferences;
    
    protected $fillable = [
        // ...
        'locale',
        'timezone',
        'time_format',
    ];
}
```

### 3. Register Middleware

To handle locale preferences globally (including URL prefixes like `/en`), it is recommended to register the middleware in your `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->web(append: [
        \BeegoodIT\FilamentI18n\Middleware\SetLocale::class,
    ]);
})
```

Alternatively, you can add it only to specific Filament panels in your panel provider:

```php
use BeegoodIT\FilamentI18n\Middleware\SetLocale;

public function panel(Panel $panel): Panel
{
    return $panel
        ->middleware([
            // ... other middleware
            SetLocale::class,
        ]);
}
```

## Usage

### User Methods

```php
// Get preferences
$user->getLocale();        // 'en' or 'de'
$user->getTimezone();      // 'Europe/Berlin'
$user->getTimeFormat();    // '12h' or '24h'

// Format time
$user->formatTime(now());  // '15:45' or '3:45 PM'
$user->formatDateTime(now()); // '2025-10-30 15:45' or '2025-10-30 3:45 PM'

// Check format
$user->prefers12HourFormat(); // true/false
```

### Filament Form Components

Build your profile settings form with dynamic locale options:

```php
use BeeGoodIT\FilamentI18n\Facades\FilamentI18n;
use Filament\Forms\Components\Radio;

Form::make()->schema([
    Radio::make('locale')
        ->label(__('filament-i18n::messages.locale'))
        ->options(FilamentI18n::localeOptions()) // Returns ['en' => 'English', ...]
        ->inline(),
    
    // ... timezone and time_format fields
])
```

### Available Locales Configuration

The package provides centralized locale configuration:

```php
// config/filament-i18n.php
return [
    'available_locales' => ['en', 'de', 'es'], // or via APP_AVAILABLE_LOCALES env var
    
    'locales' => [
        'en' => ['native' => 'English', 'flag' => '🇬🇧', 'rtl' => false],
        'de' => ['native' => 'Deutsch', 'flag' => '🇩🇪', 'rtl' => false],
        'es' => ['native' => 'Español', 'flag' => '🇪🇸', 'rtl' => false],
        // ... more locales
    ],
];
```

Publish to customize:

```bash
php artisan vendor:publish --tag=filament-i18n-config
```

### FilamentI18n Facade

```php
use BeeGoodIT\FilamentI18n\Facades\FilamentI18n;

// Get available locales
FilamentI18n::availableLocales();       // ['en', 'de', 'es']

// Get options for form select/radio (native names)
FilamentI18n::localeOptions();          // ['en' => 'English', 'de' => 'Deutsch', ...]

// Get options with flag emojis
FilamentI18n::localeOptionsWithFlags(); // ['en' => '🇬🇧 English', ...]

// Get full metadata for a locale
FilamentI18n::localeMetadata('de');     // ['native' => 'Deutsch', 'flag' => '🇩🇪', 'rtl' => false]

// Validation and utilities
FilamentI18n::isValidLocale('de');      // true
FilamentI18n::isRtl('ar');              // true
FilamentI18n::nativeName('de');         // 'Deutsch'
FilamentI18n::flag('de');               // '🇩🇪'
```

**Note**: In route files, use `config('filament-i18n.available_locales')` directly since routes load before service providers boot.

## Middleware Behavior

The `SetLocale` middleware automatically determines and sets the application locale based on the following priority:

1. **URL Segment**: If the first segment of the URL is a valid locale (e.g., `/de/dashboard`), it uses that locale and persists it to the session.
2. **User Preference**: If the user is authenticated and has a locale preference set, it uses that.
3. **Session**: If a locale has been previously stored in the session, it uses that.
4. **Browser**: The first language of `Accept-Language` that the app offers.
5. **App Default**: Falls back to `config('app.locale')`.

The middleware is registered as persistent Livewire middleware by the package, so sorting, paging and polling keep the language.

## Language & Region Page

The plugin adds a page "Language & region" (language, time zone on a map, time format; **Automatic (browser)** for language and time zone) to a panel, usually the user's Me panel. With `filament-user-profile`, in the app's `configure_panel` callback:

```php
use BeegoodIT\FilamentI18n\FilamentI18nPlugin;

$panel->plugin(FilamentI18nPlugin::make());
```

### Without "Automatic"

Where there is no browser (queue jobs, mails), automatic falls back to the app's language and `fallback_timezone`. An app that needs the user's real value there turns the choice off, for each on its own:

```php
// config/filament-i18n.php
return [
    'automatic_locale' => false,
    'automatic_timezone' => false,
];
```

The page then always saves a chosen value, and in a new app the column does not have to be nullable.

**Changing a setting in an app that has users:**

- **Turning it off:** the setting changes the page, not the data. Users on automatic keep their empty value, and it still resolves to the browser's or the app's, until they save the page. If the app needs a real value for everyone, fill the empty ones in a migration (with the app's default: the browser's value is not stored anywhere) and make the column `NOT NULL`.
- **Turning it on:** make the column nullable first, otherwise saving "Automatic" fails. Values already saved stay as they are.

### The time zone map

The map loads region boundaries from `public/data/timezones-tiny.geojson`; publish it once per app (and commit it):

```bash
php artisan vendor:publish --tag=filament-i18n-timezone-data
```

Without it the map is not shown; the select with every time zone works anyway. The region data is a simplified export of [timezone-boundary-builder](https://github.com/evansiroky/timezone-boundary-builder) (derived from OpenStreetMap, ODbL); the map credits both. Its origin was inferred from its shape on 5 Dec 2026, not recorded when it was added.

The picker is Filament's searchable select with every time zone, grouped by region and labelled with city, country and current offset (type a city, a country or an offset), on every screen size; larger screens also get the map, which loads nothing from outside the app (no CDN, no map tiles).

The map's script and stylesheet are Filament assets (an Alpine component and a stylesheet loaded on demand), so `php artisan filament:assets` must have run; most apps do it through `filament:upgrade` after `composer install`. An app that commits `public/js` and `public/css` commits `public/js/beegoodit/filament-i18n/` and `public/css/beegoodit/filament-i18n/` too.

### Building the map script

The map's source is `resources/js/components/timezone-picker.js`; Leaflet comes from npm and is bundled into `dist/` (committed), so apps need no Node build for it:

```bash
cd packages/filament-i18n
npm install
npm run build
```

Rebuild after changing the source or updating Leaflet (`npm update leaflet`, `npm audit`).

The display time zone, the browser's time zone cookie and `SetLocale` on Livewire updates are not part of the plugin: the service provider sets them for every panel.

## Time Zone

The package sets Filament's display time zone (`FilamentTimezone::set()`) for every app: tables, infolists and date pickers show times in it, while stored values stay in the app's time zone (keep `app.timezone` at `UTC`). The order:

1. **User's choice**: the user's `timezone`, if it is a valid IANA name.
2. **Browser**: a small script on every panel page keeps `Intl.DateTimeFormat().resolvedOptions().timeZone` in the cookie `filament_i18n_timezone` (functional, not encrypted, only valid IANA names are used).
3. **Fallback**: `filament-i18n.fallback_timezone`, else `app.timezone`. Used on the first page load before the cookie exists, and outside a request (queue jobs, mails).

`$user->getTimezone()` follows the same order. An app that calls `FilamentTimezone::set()` itself overrides the package; it should not need to.

Pages outside Filament panels can include the script with `@include('filament-i18n::timezone-cookie')`.

Grouping or filtering by day in SQL must convert to this time zone too (e.g. `occurred_at AT TIME ZONE ?` with `FilamentTimezone::get()`); Filament's `Group::date()` groups in the stored (UTC) day.

## Date and Time Formats

Tables and infolists show dates in the order of the current language (`M j, Y` in English, `d.m.Y` in German; `resources/lang/*/formats.php`, publishable) and times in the user's `time_format` (`H:i:s` or `g:i:s A`). A column with its own format (`->dateTime('d.m.Y')`) keeps it. `FilamentI18n::dateFormat()`, `timeFormat()` and `dateTimeFormat()` give the same formats for your own code.

## Translation

Publish and customize translations:

```bash
php artisan vendor:publish --tag=filament-i18n-lang
```

## Requirements

- PHP 8.3–8.5 on Laravel 12 or PHP 8.3–8.6 on Laravel 13
- Filament 4.0+

## License

MIT License. See [LICENSE](LICENSE) for details.

