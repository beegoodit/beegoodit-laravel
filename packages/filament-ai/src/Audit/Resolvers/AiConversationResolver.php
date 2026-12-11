<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit\Resolvers;

final class AiConversationResolver extends AiResolver
{
    protected static function key(): string
    {
        return 'conversation_id';
    }
}
