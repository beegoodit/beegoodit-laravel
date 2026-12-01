<?php

declare(strict_types=1);

/*
 * Packages that bind their test case in their own tests/Pest.php. Pest only
 * loads this root file, so the same bindings are repeated here for a run from
 * the repository root.
 */
uses(BeegoodIT\FilamentTenancyPlugins\Tests\TestCase::class)
    ->in('../packages/filament-tenancy-plugins/tests');
