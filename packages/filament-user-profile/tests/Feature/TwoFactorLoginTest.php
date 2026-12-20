<?php

namespace BeegoodIT\FilamentUserProfile\Tests\Feature;

use BeegoodIT\FilamentUserProfile\Filament\Auth\SignIn;
use BeegoodIT\FilamentUserProfile\Notifications\EmailSignInCodeNotification;
use BeegoodIT\FilamentUserProfile\Tests\PanelTestCase;
use BeegoodIT\FilamentUserProfile\Tests\PanelUser;
use Filament\Auth\Pages\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;

class TwoFactorLoginTest extends PanelTestCase
{
    /**
     * @return array<string, array{class-string<Login>}>
     */
    public static function loginPages(): array
    {
        return ["Filament's login" => [Login::class], 'the login with emailed codes' => [SignIn::class]];
    }

    /**
     * @param  class-string<Login>  $page
     */
    #[DataProvider('loginPages')]
    public function test_the_password_alone_does_not_sign_in(string $page): void
    {
        $user = $this->userWithTwoFactor();

        $this->enterPassword($user, $page)
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSee(__('filament-user-profile::auth.two_factor.code_label'));

        $this->assertGuest();
    }

    /**
     * @param  class-string<Login>  $page
     */
    #[DataProvider('loginPages')]
    public function test_a_wrong_code_is_refused_and_the_right_one_signs_in(string $page): void
    {
        $user = $this->userWithTwoFactor();

        $login = $this->enterPassword($user, $page)
            ->set('data.multiFactor.fortify.code', $this->wrongCodeFor($user))
            ->call('authenticate')
            ->assertHasErrors('data.multiFactor.fortify.code');
        $this->assertGuest();

        $login->set('data.multiFactor.fortify.code', $this->codeFor($user))
            ->call('authenticate')
            ->assertHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_code_works_only_once(): void
    {
        $user = $this->userWithTwoFactor();
        $code = $this->codeFor($user);

        $this->enterPassword($user)->set('data.multiFactor.fortify.code', $code)->call('authenticate');
        $this->assertAuthenticatedAs($user);
        auth()->logout();

        $this->enterPassword($user)
            ->set('data.multiFactor.fortify.code', $code)
            ->call('authenticate')
            ->assertHasErrors('data.multiFactor.fortify.code');
        $this->assertGuest();
    }

    public function test_a_recovery_code_signs_in_once_and_is_replaced(): void
    {
        Event::fake([RecoveryCodeReplaced::class]);
        $user = $this->userWithTwoFactor();
        [$used, $kept] = $user->recoveryCodes();

        $this->enterRecoveryCode($this->enterPassword($user), $used)->assertHasNoErrors();
        $this->assertAuthenticatedAs($user);
        $this->assertNotContains($used, $user->refresh()->recoveryCodes());
        $this->assertContains($kept, $user->recoveryCodes());
        $this->assertCount(2, $user->recoveryCodes());
        Event::assertDispatchedTimes(RecoveryCodeReplaced::class, 1);
        auth()->logout();

        $this->enterRecoveryCode($this->enterPassword($user), $used)
            ->assertHasErrors('data.multiFactor.fortify.recoveryCode');
        $this->assertGuest();
    }

    public function test_without_two_factor_the_password_is_enough(): void
    {
        $user = $this->user();

        $this->enterPassword($user)->assertHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_setup_that_was_never_confirmed_does_not_ask_for_a_code(): void
    {
        $user = $this->userWithTwoFactor(['two_factor_confirmed_at' => null]);

        $this->enterPassword($user)->assertHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_five_wrong_codes_block_the_user_from_every_address(): void
    {
        $user = $this->userWithTwoFactor();

        foreach (range(1, 5) as $attempt) {
            $this->fromAnotherAddress();
            $this->enterPassword($user)
                ->set('data.multiFactor.fortify.code', $this->wrongCodeFor($user))
                ->call('authenticate');
        }

        $this->fromAnotherAddress();
        $challenge = $this->enterPassword($user)
            ->set('data.multiFactor.fortify.code', $this->codeFor($user))
            ->call('authenticate');

        // Recent Filament versions throttle the challenge before the provider validates the field.
        if (method_exists(Login::class, 'isMultiFactorChallengeRateLimited')) {
            $challenge->assertNotified(__('filament-panels::auth/pages/login.notifications.throttled.title'));
        } else {
            $challenge->assertHasErrors('data.multiFactor.fortify.code');
        }

        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->fromAnotherAddress();
        $this->enterPassword($user)
            ->set('data.multiFactor.fortify.code', $this->codeFor($user))
            ->call('authenticate')
            ->assertHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_emailed_code_does_not_replace_the_two_factor_code(): void
    {
        $user = $this->userWithTwoFactor();

        $login = $this->enterEmailedCode($user)
            ->assertHasNoErrors()
            ->assertNoRedirect()
            ->assertSee(__('filament-user-profile::auth.two_factor.code_label'));
        $this->assertGuest();
        $this->assertArrayHasKey('code', $login->get('data.twoFactor') ?? [], 'without the value, the browser cannot bind the field');
        $this->assertSame($user->email, $login->get('data.email'));

        $login->call('authenticate')->assertHasErrors('data.twoFactor.code');
        $this->assertGuest();

        $login->set('data.twoFactor.code', $this->wrongCodeFor($user))
            ->call('authenticate')
            ->assertHasErrors('data.twoFactor.code');
        $this->assertGuest();

        $login->set('data.twoFactor.code', $this->codeFor($user))->call('authenticate')->assertHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_recovery_code_works_after_an_emailed_code(): void
    {
        $user = $this->userWithTwoFactor();

        $this->enterEmailedCode($user)
            ->set('data.twoFactor.useRecoveryCode', true)
            ->set('data.twoFactor.recoveryCode', $user->recoveryCodes()[0])
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_an_emailed_code_is_enough_without_two_factor(): void
    {
        $user = $this->user();

        $this->enterEmailedCode($user)->assertHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_two_factor_step_after_an_emailed_code_ends_after_ten_minutes(): void
    {
        $user = $this->userWithTwoFactor();
        $login = $this->enterEmailedCode($user);

        $this->travel(11)->minutes();

        $login->set('data.twoFactor.code', $this->codeFor($user))
            ->call('authenticate')
            ->assertHasErrors('data.email')
            ->assertSet('awaitingTwoFactor', null);
        $this->assertGuest();
    }

    public function test_starting_over_ends_the_two_factor_step(): void
    {
        $this->enterEmailedCode($this->userWithTwoFactor())
            ->call('showCode')
            ->assertSet('awaitingTwoFactor', null)
            ->assertSet('codeSent', false);
    }

    public function test_another_email_address_in_the_two_factor_step_signs_in_only_the_first_user(): void
    {
        $user = $this->userWithTwoFactor();
        $other = $this->userWithTwoFactor();

        $this->enterEmailedCode($user)
            ->set('data.email', $other->email)
            ->set('data.twoFactor.code', $this->codeFor($other))
            ->call('authenticate')
            ->assertHasErrors('data.twoFactor.code');
        $this->assertGuest();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function languages(): array
    {
        return ['de' => ['de'], 'es' => ['es'], 'ro' => ['ro'], 'hu' => ['hu'], 'hr' => ['hr']];
    }

    #[DataProvider('languages')]
    public function test_every_language_has_its_own_two_factor_texts(string $language): void
    {
        $english = trans('filament-user-profile::auth.two_factor', locale: 'en');
        $translated = trans('filament-user-profile::auth.two_factor', locale: $language);

        $this->assertIsArray($english);
        $this->assertIsArray($translated);
        $this->assertSame(array_keys($english), array_keys($translated));
        $this->assertSame([], array_keys(array_intersect_assoc($english, $translated)));
    }

    /**
     * @param  class-string<Login>  $page
     */
    private function enterPassword(PanelUser $user, string $page = Login::class): Testable
    {
        return Livewire::test($page)
            ->set('data.email', $user->email)
            ->set('data.password', self::PASSWORD)
            ->call('authenticate');
    }

    private function enterRecoveryCode(Testable $login, string $code): Testable
    {
        return $login->set('data.multiFactor.fortify.useRecoveryCode', true)
            ->set('data.multiFactor.fortify.recoveryCode', $code)
            ->call('authenticate');
    }

    private function enterEmailedCode(PanelUser $user): Testable
    {
        Notification::fake();

        $login = Livewire::test(SignIn::class)
            ->call('showCode')
            ->set('data.email', $user->email)
            ->call('authenticate');

        $code = null;
        Notification::assertSentOnDemand(EmailSignInCodeNotification::class, function (EmailSignInCodeNotification $notification) use (&$code): bool {
            $code = $notification->code;

            return true;
        });

        return $login->set('data.code', $code)->call('authenticate');
    }

    /**
     * Filament counts sign-ins per address. Without its count, the next request is like one from elsewhere.
     */
    private function fromAnotherAddress(): void
    {
        RateLimiter::clear('livewire-rate-limiter:'.sha1(Login::class.'|authenticate|'.request()->ip()));
    }
}
