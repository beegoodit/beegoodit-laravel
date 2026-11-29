<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentTimeline\Data;

/**
 * A small badge on a timeline entry, such as the channel an entry came from.
 */
final readonly class TimelineTag
{
    /**
     * @param  string|null  $color  Any CSS colour; null renders a neutral badge
     */
    public function __construct(
        public string $label,
        public ?string $color = null,
    ) {}

    public static function make(string $label, ?string $color = null): self
    {
        return new self($label, $color);
    }
}
