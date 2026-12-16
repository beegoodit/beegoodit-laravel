<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit;

use BeegoodIT\FilamentAi\Audit\Resolvers\AiConversationResolver;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiInvocationResolver;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiMcpTokenResolver;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiModelResolver;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiProviderResolver;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiSourceResolver;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiToolCallResolver;
use BeegoodIT\FilamentAi\Audit\Resolvers\AiToolResolver;

/**
 * owen-it's resolvers that fill filament-ai's columns of an audit row.
 */
final class AuditResolvers
{
    private const RESOLVERS = [
        AuditColumns::SOURCE => AiSourceResolver::class,
        AuditColumns::CONVERSATION => AiConversationResolver::class,
        AuditColumns::INVOCATION => AiInvocationResolver::class,
        AuditColumns::MCP_TOKEN => AiMcpTokenResolver::class,
        AuditColumns::TOOL => AiToolResolver::class,
        AuditColumns::TOOL_CALL => AiToolCallResolver::class,
        AuditColumns::PROVIDER => AiProviderResolver::class,
        AuditColumns::MODEL => AiModelResolver::class,
    ];

    public static function add(): void
    {
        config(['audit.resolvers' => array_merge((array) config('audit.resolvers', []), self::RESOLVERS)]);
    }

    public static function remove(): void
    {
        config(['audit.resolvers' => array_diff_key((array) config('audit.resolvers', []), self::RESOLVERS)]);
    }
}
