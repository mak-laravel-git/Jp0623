<?php

namespace App\Mail\Notices;

/**
 * A member's custom price was removed, so they move to the default price.
 */
class MembershipCustomPriceRemovedMail extends NoticeMail
{
    public function __construct(public int $price, public ?string $appliesFrom) {}

    public function subjectLine(): string
    {
        return 'Your membership price changed';
    }

    protected function lines(): array
    {
        return [
            "Your custom price was removed. Your monthly membership price is now \${$this->price}.",
            $this->appliesFrom === null
                ? 'It applies to your next payment.'
                : "Your current paid period does not change. The new price applies from your next renewal on {$this->appliesFrom}.",
        ];
    }

    protected function button(): ?array
    {
        return ['label' => 'View membership', 'url' => route('subscription.index')];
    }
}
