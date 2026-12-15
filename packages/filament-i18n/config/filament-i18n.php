<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Available Locales
    |--------------------------------------------------------------------------
    |
    | List of locale codes that are available in your application.
    | Can be set via APP_AVAILABLE_LOCALES env variable (comma-separated).
    |
    */
    'available_locales' => env('APP_AVAILABLE_LOCALES')
        ? explode(',', env('APP_AVAILABLE_LOCALES'))
        : ['en', 'de', 'es'],

    /*
    |--------------------------------------------------------------------------
    | Fallback Time Zone
    |--------------------------------------------------------------------------
    |
    | Shown before the browser's time zone is known (the first page load,
    | queue jobs, mails) for a user on automatic. Null: app.timezone.
    |
    */
    'fallback_timezone' => null,

    /*
    |--------------------------------------------------------------------------
    | Automatic Language and Time Zone
    |--------------------------------------------------------------------------
    |
    | Whether the page "Language & region" offers "Automatic (browser)" for
    | each. Automatic is saved as empty. Turn one off if the app needs a real
    | value where there is no browser (queue jobs, mails).
    |
    | These settings change the page, not the saved data. In an app with users:
    | - Turning one on: make its column nullable first, otherwise saving
    |   "Automatic" fails.
    | - Turning one off: users on automatic keep their empty value until they
    |   save the page. To give everyone a real value, fill the empty ones in
    |   a migration and make the column NOT NULL.
    |
    */
    'automatic_locale' => true,
    'automatic_timezone' => true,

    /*
    |--------------------------------------------------------------------------
    | Locale Metadata
    |--------------------------------------------------------------------------
    |
    | Full metadata for each supported locale. Add entries here for any
    | locales you want to support. The consuming app can extend this by
    | publishing and modifying this config.
    |
    | Each locale entry contains:
    | - native: The locale name in its native language
    | - flag: Emoji flag for visual display
    | - rtl: Whether the language is right-to-left
    |
    */
    'locales' => [
        'en' => ['native' => 'English', 'flag' => '🇬🇧', 'rtl' => false],
        'de' => ['native' => 'Deutsch', 'flag' => '🇩🇪', 'rtl' => false],
        'es' => ['native' => 'Español', 'flag' => '🇪🇸', 'rtl' => false],
        'fr' => ['native' => 'Français', 'flag' => '🇫🇷', 'rtl' => false],
        'it' => ['native' => 'Italiano', 'flag' => '🇮🇹', 'rtl' => false],
        'pt' => ['native' => 'Português', 'flag' => '🇵🇹', 'rtl' => false],
        'nl' => ['native' => 'Nederlands', 'flag' => '🇳🇱', 'rtl' => false],
        'pl' => ['native' => 'Polski', 'flag' => '🇵🇱', 'rtl' => false],
        'ru' => ['native' => 'Русский', 'flag' => '🇷🇺', 'rtl' => false],
        'zh' => ['native' => '中文', 'flag' => '🇨🇳', 'rtl' => false],
        'ja' => ['native' => '日本語', 'flag' => '🇯🇵', 'rtl' => false],
        'ko' => ['native' => '한국어', 'flag' => '🇰🇷', 'rtl' => false],
        'ar' => ['native' => 'العربية', 'flag' => '🇸🇦', 'rtl' => true],
        'he' => ['native' => 'עברית', 'flag' => '🇮🇱', 'rtl' => true],
        'tr' => ['native' => 'Türkçe', 'flag' => '🇹🇷', 'rtl' => false],
        'ro' => ['native' => 'Română', 'flag' => '🇷🇴', 'rtl' => false],
        'hu' => ['native' => 'Magyar', 'flag' => '🇭🇺', 'rtl' => false],
        'hr' => ['native' => 'Hrvatski', 'flag' => '🇭🇷', 'rtl' => false],
    ],
];
