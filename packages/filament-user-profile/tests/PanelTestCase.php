<?php

namespace BeegoodIT\FilamentUserProfile\Tests;

use BeegoodIT\FilamentUserProfile\FilamentUserProfileServiceProvider;
use BeegoodIT\FilamentUserProfile\UserProfileHelper;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Features;
use Laravel\Fortify\FortifyServiceProvider;
use Laravel\Fortify\RecoveryCode;
use Laravel\Fortify\TwoFactorAuthenticatable;
use PragmaRX\Google2FA\Google2FA;

/**
 * Runs the real /me panel, with Filament, Livewire and Fortify.
 */
abstract class PanelTestCase extends TestCase
{
    protected const PASSWORD = 'correct-password';

    protected function getPackageProviders($app): array
    {
        return [
            \BladeUI\Icons\BladeIconsServiceProvider::class,
            \BladeUI\Heroicons\BladeHeroiconsServiceProvider::class,
            \RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider::class,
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
            FortifyServiceProvider::class,
            FilamentUserProfileServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('cache.default', 'array');
        $app['config']->set('session.driver', 'array');
        $app['config']->set('auth.providers.users.model', PanelUser::class);
        $app['config']->set('fortify.views', false);
        $app['config']->set('fortify.features', [Features::twoFactorAuthentication(['confirm' => true])]);
        $app['config']->set('filament-user-profile.sign_in_methods', ['password', 'email_code']);

        // The panel is built before the tables exist, and leaves the two-factor page out without the columns.
        (new \ReflectionProperty(UserProfileHelper::class, 'hasTwoFactorColumnsCache'))->setValue(null, true);
    }

    protected function defineDatabaseMigrations(): void
    {
        parent::defineDatabaseMigrations();

        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::table('users', function (Blueprint $table): void {
            $table->string('password')->nullable()->change();
        });

        (require dirname(__DIR__).'/database/migrations/add_two_factor_columns_to_users_table.php.stub')->up();

        $this->withoutVite();

        Filament::setCurrentPanel(Filament::getPanel('me'));
    }

    protected function tearDown(): void
    {
        UserProfileHelper::clearColumnCache();

        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function user(array $attributes = []): PanelUser
    {
        $user = new PanelUser;
        $user->forceFill([
            'name' => 'Ada',
            'email' => Str::random(8).'@example.com',
            'password' => bcrypt(self::PASSWORD),
            'email_verified_at' => now(),
            ...$attributes,
        ])->save();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function userWithTwoFactor(array $attributes = []): PanelUser
    {
        return $this->user([
            'two_factor_secret' => encrypt(app(TwoFactorAuthenticationProvider::class)->generateSecretKey()),
            'two_factor_recovery_codes' => encrypt((string) json_encode([RecoveryCode::generate(), RecoveryCode::generate()])),
            'two_factor_confirmed_at' => now(),
            ...$attributes,
        ]);
    }

    protected function codeFor(PanelUser $user): string
    {
        return app(Google2FA::class)->getCurrentOtp(decrypt($user->refresh()->two_factor_secret));
    }

    /**
     * Six digits that are no valid code now or in the neighbouring time steps.
     */
    protected function wrongCodeFor(PanelUser $user): string
    {
        $google2fa = app(Google2FA::class);
        $secret = decrypt($user->refresh()->two_factor_secret);

        for ($number = 0; ; $number++) {
            $code = str_pad((string) $number, 6, '0', STR_PAD_LEFT);

            if ($google2fa->verifyKey($secret, $code, 4) === false) {
                return $code;
            }
        }
    }
}

class PanelUser extends Authenticatable implements FilamentUser
{
    use Notifiable;
    use TwoFactorAuthenticatable;

    protected $table = 'users';

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }
}
