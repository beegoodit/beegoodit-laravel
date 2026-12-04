<?php

namespace BeegoodIT\FilamentI18n\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array availableLocales()
 * @method static array localeOptions()
 * @method static array localeOptionsWithFlags()
 * @method static array|null localeMetadata(string $locale)
 * @method static bool isValidLocale(string $locale)
 * @method static bool isRtl(string $locale)
 * @method static string nativeName(string $locale)
 * @method static string flag(string $locale)
 * @method static bool isValidTimezone(?string $timezone)
 * @method static string fallbackTimezone()
 * @method static string|null browserTimezone(?\Illuminate\Http\Request $request = null)
 * @method static string|null browserLocale(?\Illuminate\Http\Request $request = null)
 * @method static string resolveTimezone(?string $chosen, ?\Illuminate\Http\Request $request = null)
 * @method static string resolveLocale(?string $chosen, ?\Illuminate\Http\Request $request = null)
 * @method static string dateFormat()
 * @method static string timeFormat()
 * @method static string dateTimeFormat()
 *
 * @see \BeegoodIT\FilamentI18n\I18nHelper
 */
class FilamentI18n extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'filament-i18n';
    }
}
