<?php

namespace App\Mail\Notices;

/**
 * Tells a member that their lead return request was rejected, with the admin's note.
 */
class LeadReturnRejectedMail extends NoticeMail
{
    public function __construct(public string $reference, public string $note) {}

    public function subjectLine(): string
    {
        return "Your return request for lead {$this->reference} was not approved";
    }

    protected function lines(): array
    {
        return ['We reviewed your request and could not approve the return.'];
    }

    protected function details(): array
    {
        return ['Note from our team' => $this->note];
    }

    protected function button(): ?array
    {
        return ['label' => 'View return requests', 'url' => route('leads.refunds')];
    }
}
