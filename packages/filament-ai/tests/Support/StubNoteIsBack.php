<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Tests\Support;

/**
 * A deleted note is back when another one has its title.
 */
final class StubNoteIsBack
{
    public function __invoke(StubNote $note): bool
    {
        return StubNote::query()->where('title', $note->title)->exists();
    }
}
