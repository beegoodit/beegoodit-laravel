# Filament Timeline Package

An abstract chronological history feed for Filament applications.

## Features
- **Abstract Discovery**: Decoupled from specific models via `ProvidesTimeline` and `ProvidesTimelineEvent` contracts.
- **Multi-Source Aggregation**: Collect entries from models and external `TimelineProvider` services.
- **Horizontal & Vertical Layouts**: Responsive timeline UI with smooth scrolling.
- **Premium Interaction**: 
    - Drag-to-scroll
    - Dynamic width measurement
    - Fading edge effects
    - Year-clustered navigation dots
- **Fully Localized**: Support for English, German, and Spanish.

## Installation

```bash
composer require beegoodit/filament-timeline
```

## Configuration

Register your providers in `config/filament-timeline.php`:

```php
return [
    'providers' => [
        App\Services\Timeline\Providers\AchievementProvider::class,
    ],
];
```

## Usage

### 1. Implement Contracts

Add the `ProvidesTimeline` interface to your model:

```php
use BeegoodIT\FilamentTimeline\Contracts\ProvidesTimeline;
use BeegoodIT\FilamentTimeline\Data\TimelineEntry;

class Project extends Model implements ProvidesTimeline
{
    public function toTimeline(): Collection
    {
        return $this->milestones->map(fn ($m) => TimelineEntry::make(
            title: $m->name,
            occurredAt: $m->completed_at
        ));
    }
}
```

### 2. UI Component

Add the `TimelineWidget` to your Filament page or dashboard:

```php
protected function getFooterWidgets(): array
{
    return [
        TimelineWidget::make([
            'subject' => $this->record,
            'direction' => 'horizontal', // or 'vertical'
        ]),
    ];
}
```

### 3. Options for the vertical layout

All of these are off by default; a widget configured without them renders as before.

```php
TimelineWidget::make([
    'subject' => $this->record,
    'grouping' => 'day',       // entries under day headings, clock time on the card
    'sortable' => true,        // a button that flips newest first / oldest first
    'defaultOrder' => 'desc',  // 'desc' (newest first) or 'asc'
    'framed' => false,         // no section, heading or refresh button around the timeline
    'heading' => 'Timeline',   // replaces the frame's "History"
    'hiddenWhenEmpty' => true, // render nothing while there are no entries
    'refreshOn' => ['records-changed'], // Livewire events that reload the entries
]),
```

An entry made with `hasTime: false` shows `--:--` in place of a clock time, for dates that carry no time of day.

The viewer's order is kept in the session, so it carries over from one subject to the next. Entries without a date form a last group.

### 4. Tags

An entry can carry any number of tags, shown as small badges on the vertical card. The colour is any CSS colour and is optional.

```php
use BeegoodIT\FilamentTimeline\Data\TimelineTag;

TimelineEntry::make(
    title: 'Invoice 2026-114',
    occurredAt: $document->created_at,
    tags: [
        TimelineTag::make('Paperless', '#b45309'),
        TimelineTag::make('Household'),
    ],
);
```

## Testing

The package includes a Pest-based test suite.

```bash
vendor/bin/pest
```

## Standards
- **PHP**: 8.4+
- **Laravel**: 12.0+
- **Filament**: 4.x or 5.x
- **Livewire**: 3.x or 4.x
- **Code Style**: PSR-12 (via Pint/Rector)
- **Static Analysis**: PHPStan Level Max
