<?php

declare(strict_types=1);

namespace BeegoodIT\LaravelInitialsAvatar\Tests;

use BeegoodIT\LaravelInitialsAvatar\LaravelInitialsAvatarServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [LaravelInitialsAvatarServiceProvider::class];
    }
}
