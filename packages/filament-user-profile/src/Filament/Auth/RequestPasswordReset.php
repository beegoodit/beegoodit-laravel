<?php

namespace BeegoodIT\FilamentUserProfile\Filament\Auth;

use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as FilamentRequestPasswordReset;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Password;

/**
 * Answers the same whether an account exists or not, and says so. Filament says "We can't find a user with that email address",
 * and in version 4 "Please wait before retrying" only for an address that has an account.
 */
class RequestPasswordReset extends FilamentRequestPasswordReset
{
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
