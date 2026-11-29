<?php

namespace App\Mail\Notices;

/**
 * A membership without auto-renew reached the end of its paid period.
 */
class MembershipEndedMail extends NoticeMail
{
    public function subjectLine(): string
    {
        return 'Your membership has ended';
    }

    protected function lines(): array
    {
        return ['Your paid period is over and auto-renew was off, so you were not charged again. You can subscribe again at any time.'];
    }

    protected function button(): ?array
    {
        return ['label' => 'Subscribe again', 'url' => route('subscription.index')];
    }
}
