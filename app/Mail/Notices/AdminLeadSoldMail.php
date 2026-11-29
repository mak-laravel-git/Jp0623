<?php

namespace App\Mail\Notices;

/**
 * Tells the admins that a lead was sold.
 */
class AdminLeadSoldMail extends NoticeMail
{
    public function __construct(
        public string $reference,
        public string $buyerName,
        public string $buyerEmail,
        public int $price,
        public int $credits,
    ) {}

    public function subjectLine(): string
    {
        return "Lead {$this->reference} was sold for \${$this->price}";
    }

    protected function lines(): array
    {
        return ['A member bought a lead.'];
    }

    protected function details(): array
    {
        return [
            'Lead' => $this->reference,
            'Member' => $this->buyerName,
            'Member email' => $this->buyerEmail,
            'Price' => '$'.$this->price,
            'Paid with Credits' => $this->credits > 0 ? $this->credits.' Credits' : null,
        ];
    }

    protected function button(): ?array
    {
        return ['label' => 'View payments', 'url' => route('admin.payments.index')];
    }
}
