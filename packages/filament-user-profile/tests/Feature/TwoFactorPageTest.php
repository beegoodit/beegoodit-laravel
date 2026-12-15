<?php

namespace BeegoodIT\FilamentUserProfile\Tests\Feature;

use BeegoodIT\FilamentUserProfile\Filament\Pages\TwoFactor;
use BeegoodIT\FilamentUserProfile\Tests\PanelTestCase;
use BeegoodIT\FilamentUserProfile\Tests\PanelUser;
use Laravel\Fortify\Features;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;

class TwoFactorPageTest extends PanelTestCase
{
    public function test_the_recovery_codes_show_once_the_setup_is_confirmed(): void
    {
        $user = $this->user();

        $page = $this->page($user)->call('enable');
        $page->set('code', $this->codeFor($user))->call('confirmTwoFactor')->assertHasNoErrors();

        $codes = $user->refresh()->recoveryCodes();
        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertCount(8, $codes);
        $page->assertSet('recoveryCodes', $codes)
            ->assertSee($codes[0])
            ->assertSee(__('filament-user-profile::auth.two_factor.save_codes'));
    }

    public function test_the_page_does_not_send_the_recovery_codes_unasked(): void
    {
        $user = $this->userWithTwoFactor();

        $this->page($user)
            ->assertSet('recoveryCodes', [])
            ->assertDontSee($user->recoveryCodes()[0]);
    }

    public function test_a_setup_that_was_never_confirmed_is_removed(): void
    {
        $user = $this->userWithTwoFactor(['two_factor_confirmed_at' => null]);

        $this->page($user);

        $this->assertNull($user->refresh()->two_factor_secret);
    }

    public function test_the_setup_does_not_open_again_once_two_factor_is_on(): void
    {
        $user = $this->userWithTwoFactor();
        $secret = $user->two_factor_secret;

        $this->page($user)->call('enable')->assertForbidden();

        $this->assertSame($secret, $user->refresh()->two_factor_secret);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function protectedActions(): array
    {
        return [
            'show the recovery codes' => ['showRecoveryCodes'],
            'renew the recovery codes' => ['regenerateRecoveryCodes'],
            'switch two-factor off' => ['disableTwoFactor'],
        ];
    }

    #[DataProvider('protectedActions')]
    public function test_nothing_happens_without_the_right_password(string $action): void
    {
        $user = $this->userWithTwoFactor();
        $codes = $user->recoveryCodes();

        $this->page($user)
            ->callAction($action, ['password' => 'wrong-password'])
            ->assertHasActionErrors(['password'])
            ->assertSet('recoveryCodes', []);

        $this->assertNotNull($user->refresh()->two_factor_secret);
        $this->assertSame($codes, $user->recoveryCodes());
    }

    public function test_the_password_shows_the_recovery_codes(): void
    {
        $user = $this->userWithTwoFactor();

        $this->page($user)
            ->callAction('showRecoveryCodes', ['password' => self::PASSWORD])
            ->assertHasNoActionErrors()
            ->assertSee($user->recoveryCodes()[0])
            ->call('hideRecoveryCodes')
            ->assertSet('recoveryCodes', []);
    }

    public function test_the_password_renews_the_recovery_codes(): void
    {
        $user = $this->userWithTwoFactor();
        $old = $user->recoveryCodes();

        $page = $this->page($user)
            ->callAction('regenerateRecoveryCodes', ['password' => self::PASSWORD])
            ->assertHasNoActionErrors();

        $new = $user->refresh()->recoveryCodes();
        $this->assertSame([], array_intersect($old, $new));
        $page->assertSet('recoveryCodes', $new);
    }

    public function test_the_password_switches_two_factor_off(): void
    {
        $user = $this->userWithTwoFactor();

        $this->page($user)
            ->callAction('disableTwoFactor', ['password' => self::PASSWORD])
            ->assertHasNoActionErrors()
            ->assertSet('twoFactorEnabled', false);

        $this->assertNull($user->refresh()->two_factor_secret);
    }

    public function test_a_user_without_a_password_confirms_with_a_code(): void
    {
        $user = $this->userWithTwoFactor(['password' => null]);

        $this->page($user)
            ->callAction('disableTwoFactor', ['code' => $this->wrongCodeFor($user)])
            ->assertHasActionErrors(['code']);
        $this->assertNotNull($user->refresh()->two_factor_secret);

        $this->page($user)
            ->callAction('disableTwoFactor', ['code' => $this->codeFor($user)])
            ->assertHasNoActionErrors();
        $this->assertNull($user->refresh()->two_factor_secret);
    }

    public function test_a_user_without_a_password_can_confirm_with_a_recovery_code(): void
    {
        $user = $this->userWithTwoFactor(['password' => null]);

        $this->page($user)
            ->callAction('disableTwoFactor', ['code' => $user->recoveryCodes()[1]])
            ->assertHasNoActionErrors();

        $this->assertNull($user->refresh()->two_factor_secret);
    }

    public function test_five_wrong_passwords_block_the_right_one_for_a_minute(): void
    {
        $user = $this->userWithTwoFactor();

        foreach (range(1, 5) as $attempt) {
            $this->page($user)->callAction('disableTwoFactor', ['password' => 'wrong-password']);
        }

        $this->page($user)
            ->callAction('disableTwoFactor', ['password' => self::PASSWORD])
            ->assertHasActionErrors(['password']);
        $this->assertNotNull($user->refresh()->two_factor_secret);
    }

    public function test_confirming_again_does_not_show_the_recovery_codes(): void
    {
        $user = $this->userWithTwoFactor();

        $this->page($user)
            ->set('code', $this->codeFor($user))
            ->call('confirmTwoFactor')
            ->assertForbidden();
    }

    public function test_five_wrong_setup_codes_block_the_right_one_for_a_minute(): void
    {
        $user = $this->user();
        $page = $this->page($user)->call('enable');

        foreach (range(1, 5) as $attempt) {
            $page->set('code', $this->wrongCodeFor($user))->call('confirmTwoFactor')->assertHasErrors('code');
        }

        $page->set('code', $this->codeFor($user))->call('confirmTwoFactor')->assertHasErrors('code');
        $this->assertNull($user->refresh()->two_factor_confirmed_at);
    }

    public function test_without_confirmation_the_codes_show_once_after_the_setup_and_not_on_closing_later(): void
    {
        config(['fortify.features' => [Features::twoFactorAuthentication(['confirm' => false])]]);
        $user = $this->user();

        $this->page($user)
            ->call('enable')
            ->call('closeModal')
            ->assertSet('recoveryCodes', $user->refresh()->recoveryCodes())
            ->call('hideRecoveryCodes')
            ->call('closeModal')
            ->assertSet('recoveryCodes', []);

        $this->page($user)->call('closeModal')->assertSet('recoveryCodes', []);
    }

    private function page(PanelUser $user): Testable
    {
        $this->actingAs($user);

        return Livewire::test(TwoFactor::class);
    }
}
