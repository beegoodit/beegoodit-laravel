<?php

namespace BeegoodIT\FilamentI18n\Models\Concerns;

use BeegoodIT\FilamentI18n\Facades\FilamentI18n;

trait HasI18nPreferences
{
    /**
     * The user's language: their choice, else the browser's (empty means automatic), else the app's.
     */
    public function getLocale(): string
    {
        return FilamentI18n::resolveLocale($this->locale);
    }

    /**
     * The user's time zone: their choice, else the browser's (empty means automatic), else the fallback.
     */
    public function getTimezone(): string
    {
        return FilamentI18n::resolveTimezone($this->timezone);
    }

    /**
     * Get the user's preferred time format (12h or 24h).
     */
    public function getTimeFormat(): string
    {
        return $this->time_format ?? '24h';
    }

    /**
     * Check if user prefers 12-hour time format.
     */
    public function prefers12HourFormat(): bool
    {
        return $this->getTimeFormat() === '12h';
    }

    /**
     * Format a time according to user's preference.
     */
    public function formatTime(\DateTimeInterface $time): string
    {
        return $this->prefers12HourFormat()
            ? $time->format('g:i A')  // 3:45 PM
            : $time->format('H:i');   // 15:45
    }

    /**
     * Format a date-time according to user's preference.
     */
    public function formatDateTime(\DateTimeInterface $dateTime): string
    {
        $dateFormat = 'Y-m-d';
        $timeFormat = $this->prefers12HourFormat() ? 'g:i A' : 'H:i';

        return $dateTime->format($dateFormat.' '.$timeFormat);
    }
}
