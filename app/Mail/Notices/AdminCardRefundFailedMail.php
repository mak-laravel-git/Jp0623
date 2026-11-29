<?php

namespace App\Mail\Notices;

/**
 * Square did not send a card refund back; an admin has to retry it.
 */
class AdminCardRefundFailedMail extends NoticeMail
{
    public function __construct(
        public string $reference,
        public string $member,
        public int $amount,
        public string $reason,
    ) {}

    public function subjectLine(): string
    {
        return "Card refund failed for lead {$this->reference}";
    }

    protected function lines(): array
    {
        return ['The card refund did not go through. Open Refunds and retry it.'];
    }

    protected function details(): array
    {
        return [
            'Lead' => $this->reference,
            'Member' => $this->member,
            'Card amount' => '$'.$this->amount,
            'Reason' => $this->reason,
        ];
    }

    protected function button(): ?array
    {
        return ['label' => 'Open refunds', 'url' => route('admin.refunds.index')];
    }
}
