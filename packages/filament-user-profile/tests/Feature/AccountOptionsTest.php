<?php

namespace BeegoodIT\FilamentUserProfile\Tests\Feature;

use BeegoodIT\FilamentUserProfile\Contracts\DeletesUserAccount;
use BeegoodIT\FilamentUserProfile\Support\DeleteUserModel;
use BeegoodIT\FilamentUserProfile\Tests\TestCase;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\DB;

/**
 * Email change verification and account deletion. The panel and the page need
 * Fortify and a full panel, which the package does not require; the host app
 * tests them in place. Here: the defaults, the wiring and the default deleter.
 */
class AccountOptionsTest extends TestCase
{
    public function test_config_defaults_keep_the_old_behaviour(): void
    {
        $config = require dirname(__DIR__, 2).'/config/filament-user-profile.php';

        $this->assertFalse($config['email_change_verification']);
        $this->assertTrue($config['account_deletion']);
        $this->assertNull($config['delete_account_using']);
    }

    public function test_the_panel_verifies_email_changes_only_when_configured(): void
    {
        $provider = file_get_contents(dirname(__DIR__, 2).'/src/Filament/UserProfilePanelProvider.php');

        $this->assertIsString($provider);
        $this->assertStringContainsString("if (config('filament-user-profile.email_change_verification', false)) {\n            \$panel->emailChangeVerification();", $provider);
    }

    public function test_the_profile_page_deletes_through_the_configured_deleter_and_hides_deletion_when_off(): void
    {
        $page = file_get_contents(dirname(__DIR__, 2).'/src/Filament/Pages/Profile.php');
        $view = file_get_contents(dirname(__DIR__, 2).'/resources/views/pages/profile.blade.php');

        $this->assertIsString($page);
        $this->assertIsString($view);
        $this->assertStringNotContainsString('$user->delete()', $page);
        $this->assertSame(2, substr_count($page, '$this->deleteAccount($user);'));
        $this->assertSame(4, substr_count($page, 'abort_unless($this->isAccountDeletionEnabled(), 403);'));
        $this->assertStringContainsString('@if ($this->isAccountDeletionEnabled())', $view);
    }

    public function test_the_default_deleter_deletes_the_users_row(): void
    {
        $id = DB::table('users')->insertGetId(['name' => 'Ada', 'email' => 'ada@example.test', 'password' => 'x']);
        $user = User::query()->findOrFail($id);

        $deleter = new DeleteUserModel;
        $deleter->delete($user);

        $this->assertInstanceOf(DeletesUserAccount::class, $deleter);
        $this->assertFalse(DB::table('users')->where('id', $id)->exists());
    }
}
