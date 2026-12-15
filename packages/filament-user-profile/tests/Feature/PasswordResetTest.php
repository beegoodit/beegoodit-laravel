<?php

namespace BeegoodIT\FilamentUserProfile\Tests\Feature;

use BeegoodIT\FilamentUserProfile\Tests\TestCase;

/**
 * Like the registration tests, these read the source: building the panel here
 * needs Fortify, which the package does not require. The host app tests the
 * panel itself.
 */
class PasswordResetTest extends TestCase
{
    public function test_config_defaults_to_no_password_reset(): void
    {
        $config = require dirname(__DIR__, 2).'/config/filament-user-profile.php';

        $this->assertArrayHasKey('password_reset', $config);
        $this->assertFalse($config['password_reset']);
    }

    public function test_the_panel_calls_password_reset_only_when_configured(): void
    {
        $provider = file_get_contents(dirname(__DIR__, 2).'/src/Filament/UserProfilePanelProvider.php');

        $this->assertIsString($provider);
        $this->assertStringContainsString("if (config('filament-user-profile.password_reset', false)) {\n            \$panel->passwordReset(RequestPasswordReset::class);", $provider);
    }
}
