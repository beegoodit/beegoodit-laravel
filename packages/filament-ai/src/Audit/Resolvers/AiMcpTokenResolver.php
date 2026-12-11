<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit\Resolvers;

final class AiMcpTokenResolver extends AiResolver
{
    protected static function key(): string
    {
        return 'mcp_token_id';
    }
}
