<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Tests\Support;

final class AllowEveryRevert
{
    public function __invoke(): bool
    {
        return true;
    }
}
