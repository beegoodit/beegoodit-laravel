<?php

namespace BeegoodIT\FilamentI18n\Tests\Feature;

use BeegoodIT\FilamentI18n\Middleware\SetLocale;
use BeegoodIT\FilamentI18n\Models\Concerns\HasI18nPreferences;
use BeegoodIT\FilamentI18n\Tests\TestCase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Request;
use Livewire\Mechanisms\PersistentMiddleware\PersistentMiddleware;

/**
 * @property string|null $locale
 * @property string|null $timezone
 */
class TestUser extends Authenticatable
{
    use HasI18nPreferences;

    protected $table = 'users';

    protected $guarded = [];
}

class SetLocaleMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('auth.providers.users.model', TestUser::class);
    }

    public function test_it_sets_locale_from_authenticated_user(): void
    {
        // Create a mock user object with locale
        $user = new TestUser;
        $user->locale = 'de';

        // Mock the getLocale method if it exists
        if (method_exists($user, 'getLocale')) {
            // The trait will handle this
        }

        $request = Request::create('/');
        $request->setUserResolver(fn (): \BeegoodIT\FilamentI18n\Tests\Feature\TestUser => $user);

        $middleware = new SetLocale;
        $middleware->handle($request, fn ($req) => $req);

        $this->assertEquals('de', app()->getLocale());
    }

    public function test_it_does_not_change_locale_when_user_not_authenticated(): void
    {
        $originalLocale = app()->getLocale();

        $request = Request::create('/');
        $middleware = new SetLocale;
        $middleware->handle($request, fn ($req) => $req);

        $this->assertEquals($originalLocale, app()->getLocale());
    }

    public function test_it_also_runs_on_livewire_updates(): void
    {
        $persistent = app(PersistentMiddleware::class)->getPersistentMiddleware();

        $this->assertContains(SetLocale::class, $persistent);
    }

    public function test_a_guest_gets_the_browsers_language(): void
    {
        $request = Request::create('/', 'GET', server: ['HTTP_ACCEPT_LANGUAGE' => 'de-DE,de;q=0.9,en;q=0.8']);

        (new SetLocale)->handle($request, fn ($req) => $req);

        $this->assertSame('de', app()->getLocale());
    }

    public function test_the_users_choice_beats_the_browsers_language(): void
    {
        $user = new TestUser;
        $user->locale = 'es';

        $request = Request::create('/', 'GET', server: ['HTTP_ACCEPT_LANGUAGE' => 'de-DE,de;q=0.9']);
        $request->setUserResolver(fn (): TestUser => $user);

        (new SetLocale)->handle($request, fn ($req) => $req);

        $this->assertSame('es', app()->getLocale());
    }

    public function test_a_browser_language_the_app_does_not_offer_falls_back_to_the_apps(): void
    {
        config(['app.locale' => 'en']);
        $request = Request::create('/', 'GET', server: ['HTTP_ACCEPT_LANGUAGE' => 'ja-JP,ja;q=0.9']);

        (new SetLocale)->handle($request, fn ($req) => $req);

        $this->assertSame('en', app()->getLocale());
    }
}
