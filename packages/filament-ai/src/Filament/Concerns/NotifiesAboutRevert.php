<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Filament\Concerns;

use BeegoodIT\FilamentAi\Audit\RecordDescriber;
use BeegoodIT\FilamentAi\Audit\RevertResult;
use Filament\Notifications\Notification;

trait NotifiesAboutRevert
{
    /**
     * Says how many changes were taken back, and how many were left alone and why.
     */
    protected function notifyAboutRevert(RevertResult $result): void
    {
        $skipped = [];

        foreach ($result->skippedByReason() as $reason => $count) {
            $skipped[] = trans_choice('filament-ai::ai.audit.skipped.'.$reason, $count, ['count' => $count]);
        }

        if ($result->skipped !== []) {
            $skipped[] = __('filament-ai::ai.audit.skipped_records', ['records' => $this->skippedRecords($result)]);
        }

        $notification = Notification::make()
            ->title(trans_choice('filament-ai::ai.audit.reverted', $result->reverted, ['count' => $result->reverted]))
            ->body($skipped === [] ? null : implode(' ', $skipped));

        ($skipped === [] ? $notification->success() : $notification->warning())->send();
    }

    /**
     * The first five records that were left alone, escaped: a notification's body is HTML.
     */
    private function skippedRecords(RevertResult $result): string
    {
        $describer = app(RecordDescriber::class);
        $labels = collect($result->skipped)
            ->unique(fn (array $skip): string => $skip['audit']->getAttribute('auditable_type').'|'.$skip['audit']->getAttribute('auditable_id'))
            ->take(6)
            ->map(fn (array $skip): string => e($describer->describe($skip['audit'])['label']))
            ->unique()
            ->values();

        return $labels->take(5)->implode(', ').($labels->count() > 5 ? ', …' : '');
    }
}
