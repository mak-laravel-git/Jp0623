<?php

namespace App\Mail\Notices;

/**
 * An admin created an account for somebody. No password is ever put in an email.
 */
class AccountCreatedMail extends NoticeMail
{
    public function __construct(public string $signInEmail, public bool $isAdmin) {}

    public function subjectLine(): string
    {
        return 'Your '.config('app.name').' account is ready';
    }

    protected function lines(): array
    {
        return [
            $this->isAdmin ? 'An administrator account was created for you.' : 'An account was created for you.',
            'If you were not given a password, choose "Forgot password" on the sign-in page to set one.',
        ];
    }

    protected function details(): array
    {
        return ['Sign-in email' => $this->signInEmail];
    }

    protected function button(): ?array
    {
        return ['label' => 'Sign in', 'url' => route('login')];
    }
}
