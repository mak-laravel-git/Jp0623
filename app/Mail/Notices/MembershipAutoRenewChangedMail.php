<?php

namespace App\Mail\Notices;

/**
 * Confirms that auto-renew was switched on or off.
 */
class MembershipAutoRenewChangedMail extends NoticeMail
{
    public function __construct(public bool $autoRenew, public ?string $periodEnd) {}

    public function subjectLine(): string
    {
        return $this->autoRenew ? 'Auto-renew is on' : 'Auto-renew is off';
    }

    protected function lines(): array
    {
        $date = $this->periodEnd === null ? '' : " on {$this->periodEnd}";

        return [
            $this->autoRenew
                ? "Your card will be charged when your membership renews{$date}."
                : 'You will not be charged again. Your membership stays active until the end of the paid period'.($this->periodEnd === null ? '.' : ", {$this->periodEnd}."),
        ];
    }

    protected function button(): ?array
    {
        return ['label' => 'View membership', 'url' => route('subscription.index')];
    }
}
