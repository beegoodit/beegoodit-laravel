<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Tests\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * A note is in use while it has child notes that are not taken back together with it.
 */
final class StubNoteInUse
{
    /**
     * @param  Collection<int, Model>  $reverting
     */
    public function __invoke(StubNote $note, Collection $reverting): bool
    {
        return StubNote::query()
            ->where('parent_id', $note->getKey())
            ->whereKeyNot($reverting->where('event', 'created')->pluck('auditable_id')->all())
            ->exists();
    }
}
