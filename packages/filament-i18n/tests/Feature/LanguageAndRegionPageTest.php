<?php

namespace BeegoodIT\FilamentI18n\Tests\Feature;

use BeegoodIT\FilamentI18n\Filament\Pages\LanguageAndRegion;
use BeegoodIT\FilamentI18n\FilamentI18nPlugin;
use BeegoodIT\FilamentI18n\Tests\TestCase;
use Filament\Facades\Filament;
use Filament\Panel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

class LanguageAndRegionPageTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            \BladeUI\Icons\BladeIconsServiceProvider::class,
            \BladeUI\Heroicons\BladeHeroiconsServiceProvider::class,
            \Filament\Support\SupportServiceProvider::class,
            \Livewire\LivewireServiceProvider::class,
            \Filament\Actions\ActionsServiceProvider::class,
            \Filament\Forms\FormsServiceProvider::class,
            \Filament\Infolists\InfolistsServiceProvider::class,
            \Filament\Notifications\NotificationsServiceProvider::class,
            \Filament\Schemas\SchemasServiceProvider::class,
            \Filament\Tables\TablesServiceProvider::class,
            \Filament\Widgets\WidgetsServiceProvider::class,
            \Filament\FilamentServiceProvider::class,
            ...parent::getPackageProviders($app),
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['filament-i18n.available_locales' => ['en', 'de']]);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('locale', 5)->nullable();
            $table->string('timezone', 50)->nullable();
            $table->string('time_format', 3)->default('24h');
        });

        $panel = Panel::make()->id('me')->path('me')->default()->plugin(FilamentI18nPlugin::make());
        Filament::registerPanel($panel);
        Filament::setCurrentPanel($panel);
    }

    public function test_language_and_time_zone_offer_automatic_by_default(): void
    {
        $user = $this->user(['locale' => 'de', 'timezone' => 'Europe/Berlin']);

        $this->page($user)
            ->assertSee('Automatic (browser)')
            ->assertFormFieldVisible('timezone_automatic')
            ->fillForm(['locale' => 'auto', 'timezone_automatic' => true, 'time_format' => '24h'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($user->refresh()->locale);
        $this->assertNull($user->timezone);
    }

    public function test_without_automatic_locale_a_language_must_be_chosen(): void
    {
        config(['filament-i18n.automatic_locale' => false]);
        $user = $this->user(['locale' => 'de', 'timezone' => 'Europe/Berlin']);

        $this->page($user)
            ->assertFormFieldVisible('timezone_automatic')
            ->fillForm(['locale' => 'auto'])
            ->call('save')
            ->assertHasFormErrors(['locale']);

        $this->assertSame('de', $user->refresh()->locale);
    }

    public function test_without_automatic_locale_the_page_starts_on_the_language_in_use(): void
    {
        config(['filament-i18n.automatic_locale' => false, 'app.locale' => 'de']);
        $user = $this->user(['locale' => null, 'timezone' => 'Europe/Berlin']);

        $this->page($user)->assertFormSet(['locale' => app('filament-i18n')->resolveLocale(null)]);
    }

    public function test_without_automatic_time_zone_the_picker_always_shows_and_a_value_is_saved(): void
    {
        config(['filament-i18n.automatic_timezone' => false]);
        $user = $this->user(['locale' => 'de', 'timezone' => null]);

        $this->page($user)
            ->assertFormFieldHidden('timezone_automatic')
            ->assertFormFieldVisible('timezone')
            ->fillForm(['locale' => 'auto', 'timezone' => 'Europe/Madrid'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Europe/Madrid', $user->refresh()->timezone);
        $this->assertNull($user->locale, 'the two settings are independent');
    }

    public function test_without_automatic_time_zone_a_sent_automatic_is_ignored(): void
    {
        config(['filament-i18n.automatic_timezone' => false]);
        $user = $this->user(['locale' => 'de', 'timezone' => 'Europe/Berlin']);

        $this->page($user)->set('data.timezone_automatic', true)->call('save')->assertHasNoFormErrors();

        $this->assertSame('Europe/Berlin', $user->refresh()->timezone);
    }

    public function test_without_automatic_time_zone_an_empty_time_zone_is_rejected(): void
    {
        config(['filament-i18n.automatic_timezone' => false]);
        $user = $this->user(['locale' => 'de', 'timezone' => 'Europe/Berlin']);

        $this->page($user)->fillForm(['timezone' => null])->call('save')->assertHasFormErrors(['timezone' => 'required']);
    }

    /**
     * @param  array<string, string|null>  $preferences
     */
    private function user(array $preferences): User
    {
        $user = (new User)->forceFill([
            'name' => 'Player',
            'email' => 'player@example.com',
            'password' => 'secret',
            ...$preferences,
        ]);
        $user->save();

        return $user;
    }

    private function page(User $user): Testable
    {
        return Livewire::actingAs($user)->test(LanguageAndRegion::class);
    }
}
