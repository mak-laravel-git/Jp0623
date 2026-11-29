<?php

namespace App\Mail\Notices;

/**
 * Confirms to a member that their lead return request arrived.
 */
class LeadReturnReceivedMail extends NoticeMail
{
    public function __construct(public string $reference) {}

    public function subjectLine(): string
    {
        return "We received your return request for lead {$this->reference}";
    }

    protected function lines(): array
    {
        return ['Our team will review it. We will email you when it is decided.'];
    }

    protected function button(): ?array
    {
        return ['label' => 'View return requests', 'url' => route('leads.refunds')];
    }
}
