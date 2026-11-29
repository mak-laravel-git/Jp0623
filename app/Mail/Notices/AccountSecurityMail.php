<?php

namespace App\Mail\Notices;

/**
 * Warns an account owner about a change to how they sign in, so a change they did not make is noticed.
 */
class AccountSecurityMail extends NoticeMail
{
    public const EMAIL_CHANGED = 'email_changed';

    public const PASSWORD_CHANGED = 'password_changed';

    public const PHONE_CHANGED = 'phone_changed';

    public const TWO_FACTOR_ENABLED = 'two_factor_enabled';

    public const TWO_FACTOR_DISABLED = 'two_factor_disabled';

    public const ACCOUNT_DELETED = 'account_deleted';

    public function __construct(public string $event, public ?string $newValue = null) {}

    public function subjectLine(): string
    {
        return match ($this->event) {
            self::EMAIL_CHANGED => 'Your account email was changed',
            self::PASSWORD_CHANGED => 'Your password was changed',
            self::PHONE_CHANGED => 'Your phone number was changed',
            self::TWO_FACTOR_ENABLED => 'Two-factor authentication is on',
            self::TWO_FACTOR_DISABLED => 'Two-factor authentication is off',
            default => 'Your account was deleted',
        };
    }

    protected function lines(): array
    {
        $first = match ($this->event) {
            self::EMAIL_CHANGED => "The email address on your account is now {$this->newValue}.",
            self::PASSWORD_CHANGED => 'The password on your account was just changed.',
            self::PHONE_CHANGED => "The phone number on your account is now {$this->newValue}.",
            self::TWO_FACTOR_ENABLED => 'Signing in now needs a code from your authenticator app.',
            self::TWO_FACTOR_DISABLED => 'Signing in no longer needs a code from your authenticator app.',
            default => 'Your account has been deleted.',
        };

        return [
            $first,
            $this->event === self::ACCOUNT_DELETED
                ? 'If you think this is a mistake, contact our support team.'
                : 'If this was not you, contact our support team right away.',
        ];
    }

    protected function details(): array
    {
        return ['Support email' => config('receipts.email')];
    }
}
