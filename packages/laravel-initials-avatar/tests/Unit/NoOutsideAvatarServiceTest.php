<?php

declare(strict_types=1);

namespace BeegoodIT\LaravelInitialsAvatar\Tests\Unit;

use BeegoodIT\LaravelInitialsAvatar\Tests\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Guards the change of 5 Dec 2026: pictures without an upload are drawn by the app, and
 * no package sends a name to an outside avatar service again.
 */
class NoOutsideAvatarServiceTest extends TestCase
{
    private const array OUTSIDE_SERVICES = ['ui-avatars.com/api', 'gravatar.com/avatar'];

    public function test_no_package_of_the_monorepo_fetches_avatars_from_outside(): void
    {
        $packages = dirname(__DIR__, 3);

        if (! is_file(dirname($packages).'/composer.json') || ! is_dir($packages.'/filament-tenancy')) {
            $this->markTestSkipped('Runs inside the beegoodit-laravel monorepo only.');
        }

        $found = [];

        $directories = [...(glob($packages.'/*/src', GLOB_ONLYDIR) ?: []), ...(glob($packages.'/*/resources', GLOB_ONLYDIR) ?: [])];

        foreach ($directories as $directory) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory)) as $file) {
                if (! $file instanceof SplFileInfo || ! $file->isFile()) {
                    continue;
                }

                $contents = (string) file_get_contents($file->getPathname());

                foreach (self::OUTSIDE_SERVICES as $service) {
                    if (str_contains($contents, $service)) {
                        $found[] = substr($file->getPathname(), strlen($packages) + 1).': '.$service;
                    }
                }
            }
        }

        $this->assertSame([], $found);
    }
}
