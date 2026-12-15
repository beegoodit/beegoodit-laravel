<?php

namespace BeegoodIT\FilamentUserProfile\Tests\Feature;

use BeegoodIT\FilamentUserProfile\Filament\Auth\RequestPasswordReset;
use BeegoodIT\FilamentUserProfile\Tests\PanelTestCase;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Timebox;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;

class RequestPasswordResetTest extends PanelTestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('filament-user-profile.password_reset', true);
    }

    public function test_the_me_panel_uses_the_page_that_hides_whether_an_account_exists(): void
    {
        $this->assertSame(RequestPasswordReset::class, Filament::getPanel('me')->getRequestPasswordResetRouteAction());
    }

    public function test_an_unknown_address_gets_the_same_answer_as_a_known_one(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->request($user->email)->assertNotified(__('filament-user-profile::auth.password_reset.sent_title'));
        Notification::assertSentTo($user, ResetPassword::class);

        $this->request('nobody@example.com')
            ->assertNotified(__('filament-user-profile::auth.password_reset.sent_title'))
            ->assertSet('data.email', null);
    }

    public function test_asking_again_for_a_known_address_gets_the_same_answer(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->request($user->email)->assertNotified(__('filament-user-profile::auth.password_reset.sent_title'));
        $this->request($user->email)->assertNotified(__('filament-user-profile::auth.password_reset.sent_title'));

        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }

    public function test_every_request_takes_at_least_the_same_time(): void
    {
        Notification::fake();
        $timebox = new class extends Timebox
        {
            /** @var list<int> */
            public array $durations = [];

            public function call(callable $callback, int $microseconds): mixed
            {
                $this->durations[] = $microseconds;

                return $callback($this);
            }
        };
        $this->app->instance(Timebox::class, $timebox);

        $this->request('nobody@example.com');
        $this->request($this->user()->email);

        $this->assertCount(2, array_filter($timebox->durations, fn (int $duration): bool => $duration >= RequestPasswordReset::MINIMUM_MICROSECONDS));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function languages(): array
    {
        return ['de' => ['de'], 'es' => ['es'], 'ro' => ['ro'], 'hu' => ['hu'], 'hr' => ['hr']];
    }

    #[DataProvider('languages')]
    public function test_every_language_has_its_own_answer(string $language): void
    {
        $english = trans('filament-user-profile::auth.password_reset', locale: 'en');
        $translated = trans('filament-user-profile::auth.password_reset', locale: $language);

        $this->assertIsArray($translated);
        $this->assertSame(array_keys($english), array_keys($translated));
        $this->assertSame([], array_intersect_assoc($english, $translated));
    }

    private function request(string $email): Testable
    {
        return Livewire::test(RequestPasswordReset::class)
            ->set('data.email', $email)
            ->call('request');
    }
}
