<?php

declare(strict_types=1);

namespace BeegoodIT\LaravelInitialsAvatar\Tests\Unit;

use BeegoodIT\LaravelInitialsAvatar\Contracts\HasAvatarColour;
use BeegoodIT\LaravelInitialsAvatar\Filament\InitialsAvatarProvider;
use BeegoodIT\LaravelInitialsAvatar\InitialsAvatar;
use BeegoodIT\LaravelInitialsAvatar\Tests\TestCase;
use Filament\Facades\Filament;
use Filament\FilamentServiceProvider;
use Filament\Panel;
use Filament\Support\SupportServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Livewire\LivewireServiceProvider;

class FilamentProviderTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            ...parent::getPackageProviders($app),
            LivewireServiceProvider::class,
            SupportServiceProvider::class,
            FilamentServiceProvider::class,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $panel = Panel::make()->id('test')->default();
        Filament::registerPanel($panel);
        Filament::setCurrentPanel($panel);
    }

    public function test_the_provider_draws_initials_from_the_name_filament_gives(): void
    {
        $user = new class extends Model
        {
            protected $guarded = [];
        };
        $user->forceFill(['name' => 'Jane Miller']);

        $this->assertSame(InitialsAvatar::for('Jane Miller')->dataUri(), (new InitialsAvatarProvider)->get($user));
    }

    public function test_a_model_with_its_own_colour_gets_it(): void
    {
        $team = new class extends Model implements HasAvatarColour
        {
            protected $guarded = [];

            public function avatarColour(): ?string
            {
                return '#0f766e';
            }
        };
        $team->forceFill(['name' => 'Octake']);

        $this->assertSame(InitialsAvatar::for('Octake', '#0f766e')->dataUri(), (new InitialsAvatarProvider)->get($team));
    }
}
