<?php

namespace App\Mail\Notices;

/**
 * Confirms a member's inquiry about an established location or route for sale.
 */
class RouteInquiryConfirmationMail extends NoticeMail
{
    public function __construct(public string $reference, public string $city) {}

    public function subjectLine(): string
    {
        return "We received your inquiry about {$this->reference}";
    }

    protected function lines(): array
    {
        return ["Your inquiry about listing {$this->reference} ({$this->city}) was sent. We will contact you soon."];
    }
}
