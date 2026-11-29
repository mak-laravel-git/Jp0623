<?php

namespace App\Mail\Notices;

/**
 * A card refund that had failed has now been sent.
 */
class CardRefundCompletedMail extends NoticeMail
{
    public function __construct(public string $reference, public int $amount) {}

    public function subjectLine(): string
    {
        return "Your card refund for lead {$this->reference} was sent";
    }

    protected function lines(): array
    {
        return ["The \${$this->amount} refund to your card has now been sent. It can take 5-10 business days to appear."];
    }

    protected function button(): ?array
    {
        return ['label' => 'View refund history', 'url' => route('leads.refunds')];
    }
}
