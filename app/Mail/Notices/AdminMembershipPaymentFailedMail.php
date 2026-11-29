<?php

namespace App\Mail\Notices;

/**
 * Tells the admins that a member's renewal failed.
 */
class AdminMembershipPaymentFailedMail extends NoticeMail
{
    public function __construct(
        public string $member,
        public string $memberEmail,
        public int $price,
        public string $reason,
    ) {}

    public function subjectLine(): string
    {
        return "Membership renewal failed: {$this->member}";
    }

    protected function lines(): array
    {
        return ['The membership is now past due.'];
    }

    protected function details(): array
    {
        return [
            'Member' => $this->member,
            'Email' => $this->memberEmail,
            'Amount' => '$'.$this->price,
            'Reason' => $this->reason,
        ];
    }

    protected function button(): ?array
    {
        return ['label' => 'View payments', 'url' => route('admin.payments.index')];
    }
}
