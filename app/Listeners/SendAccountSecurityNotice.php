<?php

namespace App\Listeners;

use App\Mail\Notices\AccountSecurityMail;
use App\Services\NotificationMailer;
use Illuminate\Auth\Events\PasswordReset;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

/**
 * Security emails for changes made by Laravel and Fortify themselves (found by event discovery).
 */
class SendAccountSecurityNotice
{
    public function __construct(private NotificationMailer $mailer) {}

    public function handlePasswordReset(PasswordReset $event): void
    {
        $this->send($event->user->email, AccountSecurityMail::PASSWORD_CHANGED);
    }

    public function handleTwoFactorEnabled(TwoFactorAuthenticationConfirmed $event): void
    {
        $this->send($event->user->email, AccountSecurityMail::TWO_FACTOR_ENABLED);
    }

    public function handleTwoFactorDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        // Fortify also "disables" a setup that was started and never finished. Only tell the
        // user when they pressed the disable button themselves.
        if (! request()->routeIs('two-factor.disable')) {
            return;
        }

        $this->send($event->user->email, AccountSecurityMail::TWO_FACTOR_DISABLED);
    }

    private function send(string $email, string $event): void
    {
        $this->mailer->toUser($email, new AccountSecurityMail($event));
    }
}
