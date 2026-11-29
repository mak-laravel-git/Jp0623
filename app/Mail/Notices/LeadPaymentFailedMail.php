<?php

namespace App\Mail\Notices;

/**
 * A lead payment that was still being confirmed did not go through.
 */
class LeadPaymentFailedMail extends NoticeMail
{
    public function __construct(
        public string $reference,
        public int $price,
        public int $creditsRestored,
    ) {}

    public function subjectLine(): string
    {
        return "Your payment for lead {$this->reference} did not go through";
    }

    protected function lines(): array
    {
        $lines = ['The lead was not purchased.'];

        if ($this->creditsRestored > 0) {
            $lines[] = "The {$this->creditsRestored} Credits you used were returned to your account.";
        }

        $lines[] = 'You can try again if the lead is still available. If you see a card charge for it, contact us.';

        return $lines;
    }

    protected function details(): array
    {
        return ['Lead' => $this->reference, 'Price' => '$'.$this->price];
    }

    protected function button(): ?array
    {
        return ['label' => 'View billing', 'url' => route('billing.index')];
    }
}
