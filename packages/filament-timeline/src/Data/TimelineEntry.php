<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentTimeline\Data;

use Carbon\CarbonInterface;

final class TimelineEntry
{
    /**
     * @param  array<string, mixed>  $metadata
     * @param  list<TimelineTag>  $tags
     */
    public function __construct(
        public string $title,
        public ?string $description = null,
        public ?string $icon = null,
        public ?string $color = null,
        public ?CarbonInterface $occurredAt = null,
        public ?string $url = null,
        public array $metadata = [],
        public array $tags = [],
    ) {
        // We allow null occurredAt for milestones without a specific date
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @param  list<TimelineTag>  $tags
     */
    public static function make(
        string $title,
        ?string $description = null,
        ?string $icon = null,
        ?string $color = null,
        ?CarbonInterface $occurredAt = null,
        ?string $url = null,
        array $metadata = [],
        array $tags = [],
    ): self {
        return new self($title, $description, $icon, $color, $occurredAt, $url, $metadata, $tags);
    }
}
