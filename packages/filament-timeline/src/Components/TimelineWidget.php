<?php

namespace BeegoodIT\FilamentTimeline\Components;

use BeegoodIT\FilamentTimeline\Data\TimelineEntry;
use BeegoodIT\FilamentTimeline\Services\TimelineAggregator;
use Carbon\CarbonInterface;
use Filament\Widgets\Widget;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;

class TimelineWidget extends Widget
{
    public const OrderNewestFirst = 'desc';

    public const OrderOldestFirst = 'asc';

    public const GroupingNone = 'none';

    public const GroupingDay = 'day';

    protected const OrderSessionKey = 'filament-timeline.order';

    protected string $view = 'filament-timeline::livewire.timeline-widget';

    protected int|string|array $columnSpan = 'full';

    public ?Model $subject = null;

    public string $direction = 'vertical';

    /**
     * Vertical layout only: 'day' puts the entries under day headings and shows the clock time.
     */
    public string $grouping = self::GroupingNone;

    /**
     * Vertical layout only: shows a button that flips between newest first and oldest first.
     */
    public bool $sortable = false;

    /**
     * Vertical layout only: the order before the viewer has chosen one.
     */
    public string $defaultOrder = self::OrderNewestFirst;

    /**
     * False renders the timeline alone, without the section, heading and refresh button.
     */
    public bool $framed = true;

    /**
     * Replaces the frame's heading; null keeps the package's own ("History").
     */
    public ?string $heading = null;

    /**
     * True renders nothing at all while there are no entries.
     */
    public bool $hiddenWhenEmpty = false;

    /**
     * Names of Livewire events that make the timeline load its entries again.
     *
     * @var list<string>
     */
    public array $refreshOn = [];

    /**
     * The viewer's choice during this request cycle; the session keeps it between subjects.
     */
    public ?string $order = null;

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'frameHeading' => $this->heading ?? __('filament-timeline::messages.History'),
            'entries' => $this->getEntries(),
            'currentOrder' => $this->getOrder(),
            'showsOrderToggle' => $this->sortable && $this->direction !== 'horizontal',
        ];
    }

    /**
     * @return Collection<int, TimelineEntry>
     */
    public function getEntries(): Collection
    {
        $entries = $this->resolveEntries();

        if ($this->direction === 'horizontal') {
            return $entries->reverse()->values();
        }

        return $this->getOrder() === self::OrderOldestFirst
            ? $entries->reverse()->values()
            : $entries;
    }

    /**
     * @return Collection<string, Collection<int, TimelineEntry>>
     */
    public function getGroupedEntries(): Collection
    {
        /** @var Collection<int, TimelineEntry> $entries */
        $entries = $this->getEntries();

        return $entries->groupBy(fn ($entry) => $entry->occurredAt instanceof CarbonInterface
            ? (string) $entry->occurredAt->year
            : __('filament-timeline::messages.origin'));
    }

    /**
     * The entries under their day, in the current order. Entries without a date come last.
     *
     * @return Collection<string, array{label: string, entries: Collection<int, TimelineEntry>}>
     */
    public function getDayGroups(): Collection
    {
        [$dated, $undated] = $this->getEntries()
            ->partition(fn (TimelineEntry $entry): bool => $entry->occurredAt instanceof CarbonInterface);

        $groups = $dated
            ->groupBy(fn (TimelineEntry $entry): string => $entry->occurredAt->toDateString())
            ->map(fn (Collection $entries): array => [
                'label' => $entries->first()->occurredAt->translatedFormat('l, j F Y'),
                'entries' => $entries->values(),
            ]);

        if ($undated->isNotEmpty()) {
            $groups->put('undated', [
                'label' => __('filament-timeline::messages.origin'),
                'entries' => $undated->values(),
            ]);
        }

        return $groups;
    }

    public function getOrder(): string
    {
        if (! $this->sortable) {
            return self::OrderNewestFirst;
        }

        return $this->normalizeOrder($this->order)
            ?? $this->normalizeOrder(session(self::OrderSessionKey))
            ?? $this->normalizeOrder($this->defaultOrder)
            ?? self::OrderNewestFirst;
    }

    public function setOrder(string $order): void
    {
        $order = $this->normalizeOrder($order);

        if (! $this->sortable || $order === null) {
            return;
        }

        $this->order = $order;

        session()->put(self::OrderSessionKey, $order);
    }

    public function toggleOrder(): void
    {
        $this->setOrder($this->getOrder() === self::OrderOldestFirst ? self::OrderNewestFirst : self::OrderOldestFirst);
    }

    public function render(): View
    {
        /** @var view-string $view */
        $view = $this->viewName();

        return view($view, $this->getViewData());
    }

    protected function viewName(): string
    {
        if ($this->hiddenWhenEmpty && $this->resolveEntries()->isEmpty()) {
            return 'filament-timeline::livewire.timeline-widget-empty';
        }

        return $this->framed ? $this->view : 'filament-timeline::livewire.timeline-widget-unframed';
    }

    /**
     * @return array<string, string>
     */
    protected function getListeners(): array
    {
        return array_fill_keys($this->refreshOn, '$refresh');
    }

    #[On('timeline-refresh')]
    public function refresh(): void
    {
        \Illuminate\Support\Sleep::usleep(500000); // 500ms for visual feedback
    }

    /**
     * The subject's entries, newest first.
     *
     * @return Collection<int, TimelineEntry>
     */
    protected function resolveEntries(): Collection
    {
        if (! $this->subject instanceof Model) {
            return collect();
        }

        return resolve(TimelineAggregator::class)->for($this->subject);
    }

    private function normalizeOrder(mixed $order): ?string
    {
        return in_array($order, [self::OrderNewestFirst, self::OrderOldestFirst], true) ? $order : null;
    }
}
