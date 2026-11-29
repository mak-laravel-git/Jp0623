<?php

namespace App\Mail\Notices;

/**
 * The default membership price, or whether membership costs anything, changed.
 */
class MembershipPriceChangedMail extends NoticeMail
{
    public function __construct(
        public bool $free,
        public int $price,
        public ?string $appliesFrom,
    ) {}

    public function subjectLine(): string
    {
        return $this->free ? 'Membership is now free' : "Membership price: \${$this->price} per month";
    }

    protected function lines(): array
    {
        if ($this->free) {
            return ['Membership is now free. You will not be charged again.'];
        }

        return [
            "The monthly membership price is now \${$this->price}.",
            $this->appliesFrom === null
                ? 'It applies when you subscribe.'
                : "Your current paid period does not change. The new price applies from your next renewal on {$this->appliesFrom}.",
        ];
    }

    protected function button(): ?array
    {
        return ['label' => 'View membership', 'url' => route('subscription.index')];
    }
}
