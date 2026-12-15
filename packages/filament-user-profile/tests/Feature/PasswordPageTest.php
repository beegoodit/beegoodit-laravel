<?php

namespace BeegoodIT\FilamentUserProfile\Tests\Feature;

use BeegoodIT\FilamentUserProfile\Filament\Pages\Password;
use BeegoodIT\FilamentUserProfile\Tests\PanelTestCase;
use Filament\Http\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

class PasswordPageTest extends PanelTestCase
{
    public function test_a_new_password_keeps_this_session_and_ends_the_others(): void
    {
        Route::middleware(['web', AuthenticateSession::class])->get('signed-in', fn (): string => auth()->check() ? 'yes' : 'no');
        $user = $this->user();
        $this->actingAs($user)->get('signed-in')->assertSee('yes');
        $otherSession = session('password_hash_web');

        Livewire::test(Password::class)
            ->fillForm([
                'current_password' => self::PASSWORD,
                'password' => 'another-password',
                'password_confirmation' => 'another-password',
            ])
            ->call('submit')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('another-password', $user->refresh()->password));
        $this->get('signed-in')->assertOk()->assertSee('yes');
        $this->assertAuthenticatedAs($user);

        $this->withSession(['password_hash_web' => $otherSession])->get('signed-in')->assertRedirect();
        $this->assertGuest();
    }
}
