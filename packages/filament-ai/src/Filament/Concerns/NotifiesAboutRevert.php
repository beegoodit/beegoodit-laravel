<?php

declare(strict_types=1);

namespace BeegoodIT\FilamentAi\Filament\Concerns;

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

        $notification = Notification::make()
            ->title(trans_choice('filament-ai::ai.audit.reverted', $result->reverted, ['count' => $result->reverted]))
            ->body($skipped === [] ? null : implode(' ', $skipped));

        ($skipped === [] ? $notification->success() : $notification->warning())->send();
    }
}
