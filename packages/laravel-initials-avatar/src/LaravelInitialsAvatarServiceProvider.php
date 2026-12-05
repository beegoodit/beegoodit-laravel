<?php

declare(strict_types=1);

namespace BeegoodIT\LaravelInitialsAvatar;

use Illuminate\Support\ServiceProvider;

final class LaravelInitialsAvatarServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/initials-avatar.php', 'initials-avatar');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/initials-avatar.php' => config_path('initials-avatar.php'),
        ], 'initials-avatar-config');
    }
}
