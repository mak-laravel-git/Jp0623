<?php

namespace App\Mail\Notices;

/**
 * Receipt for a first membership payment or a renewal.
 */
class MembershipPaymentReceivedMail extends NoticeMail
{
    public function __construct(
        public bool $renewal,
        public int $price,
        public ?string $paidUntil,
        public int $paymentId,
    ) {}

    public function subjectLine(): string
    {
        return $this->renewal ? 'Your membership was renewed' : 'Your membership is active';
    }

    protected function lines(): array
    {
        return ["We received your payment of \${$this->price}. Thank you."];
    }

    protected function details(): array
    {
        return ['Amount' => '$'.$this->price, 'Paid until' => $this->paidUntil];
    }

    protected function button(): ?array
    {
        return ['label' => 'View receipt', 'url' => route('receipts.membership', $this->paymentId)];
    }
}
