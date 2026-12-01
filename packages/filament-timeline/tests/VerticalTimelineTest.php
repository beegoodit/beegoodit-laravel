<?php

use BeegoodIT\FilamentTimeline\Components\TimelineWidget;
use BeegoodIT\FilamentTimeline\Data\TimelineEntry;
use BeegoodIT\FilamentTimeline\Data\TimelineTag;
use BeegoodIT\FilamentTimeline\Tests\TestCase;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Livewire\Livewire;

uses(TestCase::class);

class FakeTimelineWidget extends TimelineWidget
{
    /** @var list<TimelineEntry> */
    public static array $fakeEntries = [];

    protected function resolveEntries(): Collection
    {
        return collect(self::$fakeEntries)->sortByDesc('occurredAt')->values();
    }
}

beforeEach(function (): void {
    FakeTimelineWidget::$fakeEntries = [
        new TimelineEntry(title: 'Quote received', occurredAt: Carbon::parse('2026-11-10 08:47')),
        new TimelineEntry(title: 'Date confirmed', occurredAt: Carbon::parse('2026-11-10 14:32')),
        new TimelineEntry(title: 'Invoice paid', occurredAt: Carbon::parse('2026-11-26 09:12')),
        new TimelineEntry(title: 'Undated note', occurredAt: null),
    ];
});

it('renders the vertical layout with its frame by default', function (): void {
    Livewire::test(FakeTimelineWidget::class)
        ->assertSee('History')
        ->assertSeeInOrder(['Invoice paid', 'Date confirmed', 'Quote received', 'Undated note'])
        ->assertDontSee('Newest first')
        ->assertDontSeeHtml('data-timeline-day')
        ->assertDontSeeHtml('data-timeline-tag');
});

it('renders the horizontal layout oldest first', function (): void {
    Livewire::test(FakeTimelineWidget::class, ['direction' => 'horizontal'])
        ->assertSee('History')
        ->assertSeeInOrder(['Undated note', 'Quote received', 'Date confirmed', 'Invoice paid']);
});

it('groups entries by day with undated entries last', function (): void {
    Livewire::test(FakeTimelineWidget::class, ['grouping' => 'day'])
        ->assertSeeInOrder([
            'Thursday, 26 November 2026',
            'Invoice paid',
            '09:12',
            'Tuesday, 10 November 2026',
            'Date confirmed',
            '14:32',
            'Quote received',
            '08:47',
            'Start',
            'Undated note',
        ]);
});

it('keeps undated entries last when the oldest come first', function (): void {
    Livewire::test(FakeTimelineWidget::class, ['grouping' => 'day', 'sortable' => true, 'defaultOrder' => 'asc'])
        ->assertSeeInOrder([
            'Tuesday, 10 November 2026',
            'Quote received',
            'Date confirmed',
            'Thursday, 26 November 2026',
            'Invoice paid',
            'Start',
            'Undated note',
        ]);
});

it('switches the order and remembers it for the next timeline', function (): void {
    Livewire::test(FakeTimelineWidget::class, ['sortable' => true])
        ->assertSee('Newest first')
        ->assertSeeInOrder(['Invoice paid', 'Quote received'])
        ->call('setOrder', 'asc')
        ->assertSeeInOrder(['Quote received', 'Invoice paid']);

    expect(session('filament-timeline.order'))->toBe('asc');

    Livewire::test(FakeTimelineWidget::class, ['sortable' => true])
        ->assertSeeInOrder(['Quote received', 'Invoice paid']);
});

it('ignores an unknown order and a switch on a timeline that is not sortable', function (): void {
    Livewire::test(FakeTimelineWidget::class, ['sortable' => true])
        ->call('setOrder', 'sideways')
        ->assertSeeInOrder(['Invoice paid', 'Quote received']);

    Livewire::test(FakeTimelineWidget::class)
        ->call('setOrder', 'asc')
        ->assertSeeInOrder(['Invoice paid', 'Quote received']);

    expect(session('filament-timeline.order'))->toBeNull();
});

it('renders without its frame', function (): void {
    Livewire::test(FakeTimelineWidget::class, ['framed' => false, 'sortable' => true])
        ->assertDontSee('History')
        ->assertDontSeeHtml('wire:click="refresh"')
        ->assertSeeHtml('data-timeline-order="desc"')
        ->assertSee('Invoice paid');
});

it('shows the tags of an entry', function (): void {
    FakeTimelineWidget::$fakeEntries = [
        new TimelineEntry(title: 'No tags', occurredAt: Carbon::parse('2026-11-03')),
        new TimelineEntry(title: 'One tag', occurredAt: Carbon::parse('2026-11-02'), tags: [TimelineTag::make('E-mail')]),
        new TimelineEntry(title: 'Two tags', occurredAt: Carbon::parse('2026-11-01'), tags: [
            TimelineTag::make('Paperless', '#b45309'),
            TimelineTag::make('Household'),
        ]),
    ];

    $html = Livewire::test(FakeTimelineWidget::class)
        ->assertSeeInOrder(['No tags', 'One tag', 'E-mail', 'Two tags', 'Paperless', 'Household'])
        ->assertSeeHtml('color: #b45309')
        ->html();

    expect(substr_count($html, 'data-timeline-tag'))->toBe(3);
});

it('uses a heading of the host and renders nothing while it is empty', function (): void {
    Livewire::test(FakeTimelineWidget::class, ['heading' => 'Timeline', 'hiddenWhenEmpty' => true])
        ->assertSee('Timeline')
        ->assertDontSee('History')
        ->assertSee('Invoice paid');

    FakeTimelineWidget::$fakeEntries = [];

    Livewire::test(FakeTimelineWidget::class, ['heading' => 'Timeline', 'hiddenWhenEmpty' => true])
        ->assertDontSee('Timeline')
        ->assertDontSee('No history items found.');

    Livewire::test(FakeTimelineWidget::class)
        ->assertSee('History')
        ->assertSee('No history items found.');
});

it('loads its entries again on an event the host names', function (): void {
    FakeTimelineWidget::$fakeEntries = [];

    $timeline = Livewire::test(FakeTimelineWidget::class, ['hiddenWhenEmpty' => true, 'refreshOn' => ['records-changed']])
        ->assertDontSee('Invoice paid');

    FakeTimelineWidget::$fakeEntries = [
        new TimelineEntry(title: 'Invoice paid', occurredAt: Carbon::parse('2026-11-26 09:12')),
    ];

    $timeline->dispatch('records-changed')->assertSee('Invoice paid');
});

it('takes immutable dates', function (): void {
    FakeTimelineWidget::$fakeEntries = [
        new TimelineEntry(title: 'Immutable', occurredAt: CarbonImmutable::parse('2026-11-26 09:12')),
    ];

    Livewire::test(FakeTimelineWidget::class, ['grouping' => 'day'])
        ->assertSeeInOrder(['Thursday, 26 November 2026', 'Immutable', '09:12']);
});

it('shows the order in use on its button and flips it', function (): void {
    Livewire::test(FakeTimelineWidget::class, ['sortable' => true])
        ->assertSeeHtml('data-timeline-order="desc"')
        ->assertSee('Newest first')
        ->assertDontSee('Oldest first')
        ->call('toggleOrder')
        ->assertSeeHtml('data-timeline-order="asc"')
        ->assertSee('Oldest first')
        ->assertSeeInOrder(['Quote received', 'Invoice paid'])
        ->call('toggleOrder')
        ->assertSeeHtml('data-timeline-order="desc"');
});

it('starts in the default order the host sets', function (): void {
    Livewire::test(FakeTimelineWidget::class, ['sortable' => true, 'defaultOrder' => 'asc'])
        ->assertSeeHtml('data-timeline-order="asc"');
});

it('shows no clock for an entry whose date has no time of day', function (): void {
    FakeTimelineWidget::$fakeEntries = [
        new TimelineEntry(title: 'Booking', occurredAt: Carbon::parse('2026-11-24 00:00'), hasTime: false),
        new TimelineEntry(title: 'Mail', occurredAt: Carbon::parse('2026-11-24 09:30')),
    ];

    Livewire::test(FakeTimelineWidget::class, ['grouping' => 'day'])
        ->assertSeeInOrder(['Mail', '09:30', 'Booking', '--:--'])
        ->assertDontSee('00:00');
});
