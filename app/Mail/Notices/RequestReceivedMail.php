<?php

namespace App\Mail\Notices;

/**
 * Confirms to the sender that a public form arrived. Nothing the sender typed is repeated, so the
 * form cannot be used to send somebody else a message.
 */
class RequestReceivedMail extends NoticeMail
{
    public const VENDING = 'vending';

    public const COFFEE = 'coffee';

    public const CONTACT = 'contact';

    public function __construct(public string $kind) {}

    public function subjectLine(): string
    {
        return 'We received your '.$this->what();
    }

    protected function lines(): array
    {
        return [
            "Thank you for getting in touch. We received your {$this->what()}.",
            'Our team will get back to you within one business day.',
            'If you did not send this, you can ignore this email.',
        ];
    }

    private function what(): string
    {
        return match ($this->kind) {
            self::VENDING => 'vending request',
            self::COFFEE => 'office coffee request',
            default => 'message',
        };
    }
}
