<?php

namespace BeegoodIT\FilamentTenancy\Tests\Unit;

use BeegoodIT\FilamentTenancy\Models\Concerns\HasBranding;
use BeegoodIT\FilamentTenancy\Tests\TestCase;
use BeegoodIT\LaravelInitialsAvatar\InitialsAvatar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class HasBrandingPhpUnitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('s3');
    }

    public function test_it_generates_logo_url(): void
    {
        $team = new class extends Model
        {
            use HasBranding;

            public $logo = 'teams/logo/test.png';
        };

        Storage::disk('public')->put('teams/logo/test.png', 'logo data');

        $url = $team->getLogoUrl();

        $this->assertStringContainsString('teams/logo/test.png', $url);
    }

    public function test_it_returns_null_for_empty_logo(): void
    {
        $team = new class extends Model
        {
            use HasBranding;

            public $logo;
        };

        $this->assertNull($team->getLogoUrl());
    }

    public function test_it_provides_filament_logo_url(): void
    {
        $team = new class extends Model
        {
            use HasBranding;

            public $logo = 'teams/logo/test.png';
        };

        Storage::disk('public')->put('teams/logo/test.png', 'logo data');

        $this->assertEquals($team->getLogoUrl(), $team->getFilamentLogoUrl());
    }

    public function test_a_team_without_logo_gets_initials_drawn_by_the_app_in_its_own_colour(): void
    {
        $team = new class extends Model
        {
            use HasBranding;

            public $logo;
        };
        $team->forceFill(['name' => 'Octake Team', 'primary_color' => '#0f766e']);

        $url = $team->getFilamentAvatarUrl();

        $this->assertSame(InitialsAvatar::for('Octake Team', '#0f766e')->dataUri(), $url);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', (string) $url);
        $this->assertSame('#0f766e', $team->avatarColour());
    }
}
