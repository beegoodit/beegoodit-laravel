<?php

namespace BeegoodIT\FilamentI18n\Filament\Pages;

use BeegoodIT\FilamentI18n\Facades\FilamentI18n;
use BeegoodIT\FilamentI18n\Filament\Forms\Components\TimezonePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * The user's language, time zone and time format. Empty language or time zone means automatic:
 * the browser's; `filament-i18n.automatic_locale` and `automatic_timezone` turn that choice off.
 * Registered by FilamentI18nPlugin.
 */
class LanguageAndRegion extends Page implements HasForms
{
    use InteractsWithForms;

    /**
     * The value of the language choice "Automatic (browser)"; saved as empty.
     */
    public const AUTOMATIC_LOCALE = 'auto';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament-i18n::pages.language-and-region';

    public static function getNavigationLabel(): string
    {
        return __('filament-i18n::messages.language_and_region');
    }

    public static function getSlug(?\Filament\Panel $panel = null): string
    {
        return 'language-and-region';
    }

    public function getTitle(): string
    {
        return __('filament-i18n::messages.language_and_region');
    }

    public function getSubheading(): ?string
    {
        return __('filament-i18n::messages.language_and_region_subheading');
    }

    public function mount(): void
    {
        $user = Auth::user();
        $chosenLocale = $user->locale ?? null;
        $chosenTimezone = $user->timezone ?? null;

        // The map starts on the time zone in use, so switching automatic off begins from what the user sees now.
        $this->form->fill([
            'locale' => match (true) {
                filled($chosenLocale) => $chosenLocale,
                self::offersAutomaticLocale() => self::AUTOMATIC_LOCALE,
                default => FilamentI18n::resolveLocale(null),
            },
            'timezone_automatic' => self::offersAutomaticTimezone() && blank($chosenTimezone),
            'timezone' => FilamentI18n::resolveTimezone(is_string($chosenTimezone) ? $chosenTimezone : null),
            'time_format' => $user->time_format ?? '24h',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('filament-i18n::messages.locale'))
                    ->description(__('filament-i18n::messages.language_help'))
                    ->schema([
                        Radio::make('locale')
                            ->label(__('filament-i18n::messages.locale'))
                            ->hiddenLabel()
                            ->options([
                                ...self::offersAutomaticLocale()
                                    ? [self::AUTOMATIC_LOCALE => __('filament-i18n::messages.automatic_browser')]
                                    : [],
                                ...FilamentI18n::localeOptions(),
                            ])
                            ->in([
                                ...self::offersAutomaticLocale() ? [self::AUTOMATIC_LOCALE] : [],
                                ...FilamentI18n::availableLocales(),
                            ])
                            ->inline()
                            ->required(),
                    ]),
                Section::make(__('filament-i18n::messages.timezone'))
                    ->description(__('filament-i18n::messages.timezone_help'))
                    ->schema([
                        Toggle::make('timezone_automatic')
                            ->label(__('filament-i18n::messages.automatic_browser'))
                            ->visible(self::offersAutomaticTimezone())
                            ->live(),
                        TimezonePicker::make('timezone')
                            ->label(__('filament-i18n::messages.timezone'))
                            ->hiddenLabel()
                            ->visible(fn (Get $get): bool => ! $this->isTimezoneAutomatic($get('timezone_automatic')))
                            ->required(fn (Get $get): bool => ! $this->isTimezoneAutomatic($get('timezone_automatic'))),
                    ]),
                Section::make(__('filament-i18n::messages.time_format'))
                    ->description(__('filament-i18n::messages.time_format_help'))
                    ->schema([
                        Radio::make('time_format')
                            ->label(__('filament-i18n::messages.time_format'))
                            ->hiddenLabel()
                            ->options([
                                '12h' => __('filament-i18n::messages.time_format_12h'),
                                '24h' => __('filament-i18n::messages.time_format_24h'),
                            ])
                            ->inline()
                            ->required(),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $user = Auth::user();

        if (! $user instanceof Model) {
            return;
        }

        // Automatic is saved as empty.
        $locale = $data['locale'] === self::AUTOMATIC_LOCALE ? null : $data['locale'];

        $user->forceFill([
            'locale' => $locale,
            'timezone' => $this->isTimezoneAutomatic($data['timezone_automatic'] ?? false) ? null : $data['timezone'],
            'time_format' => $data['time_format'],
        ])->save();

        app()->setLocale(FilamentI18n::resolveLocale($locale));

        if ($locale === null) {
            session()->forget('locale');
        } else {
            session(['locale' => $locale]);
        }

        Notification::make()
            ->success()
            ->title(__('filament-i18n::messages.settings_saved'))
            ->send();
    }

    private function isTimezoneAutomatic(mixed $switch): bool
    {
        return self::offersAutomaticTimezone() && (bool) $switch;
    }

    private static function offersAutomaticLocale(): bool
    {
        return (bool) config('filament-i18n.automatic_locale', true);
    }

    private static function offersAutomaticTimezone(): bool
    {
        return (bool) config('filament-i18n.automatic_timezone', true);
    }
}
