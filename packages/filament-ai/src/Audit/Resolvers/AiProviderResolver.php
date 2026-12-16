<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit\Resolvers;

final class AiProviderResolver extends AiResolver
{
    protected static function key(): string
    {
        return 'provider';
    }
}
