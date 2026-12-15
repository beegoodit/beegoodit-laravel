<?php

namespace BeegoodIT\FilamentUserProfile\Filament\Auth;

use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as FilamentRequestPasswordReset;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Timebox;

/**
 * Answers the same whether an account exists or not, and says so. Filament says "We can't find a user with that email address",
 * and in version 4 "Please wait before retrying" only for an address that has an account; older versions also answer
 * faster for an unknown address.
 */
class RequestPasswordReset extends FilamentRequestPasswordReset
{
    /**
     * Long enough for the work done for an existing account: a hashed token and a queued email.
     */
    public const MINIMUM_MICROSECONDS = 500_000;

    /**
     * Takes at least the same time for every address. Filament 5.12 does that inside; older versions do not.
     */
    public function request(): void
    {
        app(Timebox::class)->call(function (): void {
            parent::request();
        }, self::MINIMUM_MICROSECONDS);
    }

    protected function getFailureNotification(string $status): ?Notification
    {
        if (! in_array($status, [Password::INVALID_USER, Password::RESET_THROTTLED], true)) {
            return parent::getFailureNotification($status);
        }

        $this->form->fill();

        return $this->getSentNotification(Password::RESET_LINK_SENT);
    }

    /**
     * Laravel's "We have emailed your password reset link" claims more than is true for an unknown address.
     */
    protected function getSentNotification(string $status): ?Notification
    {
        return Notification::make()
            ->title(__('filament-user-profile::auth.password_reset.sent_title'))
            ->body(__('filament-user-profile::auth.password_reset.sent_body'))
            ->success();
    }
}
