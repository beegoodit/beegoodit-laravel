<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Tests\Support;

/**
 * A note may have any title but this one.
 */
final class StubNoteRules
{
    public const GONE = 'Gone';

    public function __invoke(StubNote $note): bool
    {
        return $note->title !== self::GONE;
    }
}
