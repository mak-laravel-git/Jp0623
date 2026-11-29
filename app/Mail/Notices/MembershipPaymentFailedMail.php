<?php

namespace App\Mail\Notices;

/**
 * A membership renewal could not be charged.
 */
class MembershipPaymentFailedMail extends NoticeMail
{
    public function __construct(public int $price) {}

    public function subjectLine(): string
    {
        return 'We could not renew your membership';
    }

    protected function lines(): array
    {
        return [
            "We could not complete your \${$this->price} membership renewal, so your membership is past due.",
            'Open the Membership page to pay again. If you already see a charge for this renewal, contact us before paying.',
        ];
    }

    protected function button(): ?array
    {
        return ['label' => 'Update payment', 'url' => route('subscription.index')];
    }
}
