<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Audit;

use Illuminate\Database\Eloquent\Model;

/**
 * What a revert did: how many changes it took back, and which it left alone and why.
 */
final class RevertResult
{
    public const CHANGED_SINCE = 'changed_since';

    public const NOT_ALLOWED = 'not_allowed';

    public const IN_USE = 'in_use';

    /** The old values fit no longer, e.g. a Task's board column is gone. */
    public const NO_LONGER_FITS = 'no_longer_fits';

    public const MISSING = 'missing';

    public const FAILED = 'failed';

    public int $reverted = 0;

    /** @var list<array{audit: Model, reason: string}> */
    public array $skipped = [];

    public function skip(Model $audit, string $reason): void
    {
        $this->skipped[] = ['audit' => $audit, 'reason' => $reason];
    }

    /**
     * @return array<string, int> reason => number of changes
     */
    public function skippedByReason(): array
    {
        return array_count_values(array_column($this->skipped, 'reason'));
    }
}
