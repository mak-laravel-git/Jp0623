<?php

namespace App\Mail\Notices;

/**
 * Sent once, when a new member first verifies their email.
 */
class WelcomeMemberMail extends NoticeMail
{
    public function __construct(public string $memberName) {}

    public function subjectLine(): string
    {
        return 'Welcome to '.config('app.name');
    }

    protected function greeting(): ?string
    {
        return $this->memberName === '' ? null : "Hi {$this->memberName},";
    }

    protected function lines(): array
    {
        return [
            'Your email is verified and your account is ready.',
            'You can see the location leads near you from your dashboard.',
        ];
    }

    protected function button(): ?array
    {
        return ['label' => 'Open dashboard', 'url' => route('dashboard')];
    }
}
