<?php

namespace BeegoodIT\FilamentI18n\Tests\Feature;

use BeegoodIT\FilamentI18n\I18nHelper;
use BeegoodIT\FilamentI18n\Models\Concerns\HasI18nPreferences;
use BeegoodIT\FilamentI18n\Tests\TestCase;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Request;

/**
 * @property string|null $timezone
 */
class TimezoneUser extends Authenticatable
{
    use HasI18nPreferences;

    protected $table = 'users';

    protected $guarded = [];
}

class DisplayTimezoneTest extends TestCase
{
    private function browserSends(?string $timezone): void
    {
        $cookies = $timezone === null ? [] : [I18nHelper::TIMEZONE_COOKIE => $timezone];

        $this->app->instance('request', Request::create('/', 'GET', cookies: $cookies));
    }

    private function userWithTimezone(?string $timezone): TimezoneUser
    {
        $user = new TimezoneUser;
        $user->timezone = $timezone;

        return $user;
    }

    public function test_a_users_chosen_time_zone_wins_over_the_browsers(): void
    {
        $this->browserSends('America/New_York');
        $this->actingAs($this->userWithTimezone('Europe/Berlin'));

        $this->assertSame('Europe/Berlin', FilamentTimezone::get());
    }

    public function test_a_user_on_automatic_gets_the_browsers_time_zone(): void
    {
        $this->browserSends('America/New_York');
        $this->actingAs($this->userWithTimezone(null));

        $this->assertSame('America/New_York', FilamentTimezone::get());
    }

    public function test_before_the_browser_is_known_the_fallback_is_used(): void
    {
        config(['filament-i18n.fallback_timezone' => 'Europe/Berlin']);
        $this->browserSends(null);
        $this->actingAs($this->userWithTimezone(null));

        $this->assertSame('Europe/Berlin', FilamentTimezone::get());
    }

    public function test_without_a_fallback_the_apps_time_zone_is_used(): void
    {
        $this->browserSends(null);

        $this->assertSame(config('app.timezone'), FilamentTimezone::get());
    }

    public function test_an_invalid_time_zone_from_the_browser_is_ignored(): void
    {
        $this->browserSends('Mars/Olympus');
        $this->actingAs($this->userWithTimezone(null));

        $this->assertSame(config('app.timezone'), FilamentTimezone::get());
    }

    public function test_panel_pages_carry_the_script_and_its_cookie_is_not_encrypted(): void
    {
        $html = (string) FilamentView::renderHook(PanelsRenderHook::HEAD_END);
        $encryptCookies = new EncryptCookies(new Encrypter(str_repeat('a', 16)));

        $this->assertStringContainsString(I18nHelper::TIMEZONE_COOKIE, $html);
        $this->assertStringContainsString('Intl.DateTimeFormat', $html);
        $this->assertTrue($encryptCookies->isDisabled(I18nHelper::TIMEZONE_COOKIE));
    }
}
