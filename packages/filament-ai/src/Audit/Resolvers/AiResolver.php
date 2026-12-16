<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit\Resolvers;

use BeegoodIT\FilamentAi\Audit\AiAuditContext;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Contracts\Resolver;

/**
 * An owen-it resolver for one of filament-ai's audit columns: the value of the
 * running AI tool call, or null while a person works.
 */
abstract class AiResolver implements Resolver
{
    abstract protected static function key(): string;

    public static function resolve(Auditable $auditable): ?string
    {
        return app(AiAuditContext::class)->value(static::key());
    }
}
