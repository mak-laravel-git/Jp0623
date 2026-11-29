<?php

namespace App\Mail\Notices;

/**
 * Alerts a member about a new lead in their area. It never carries the business name or any
 * contact detail: those are what the member pays for.
 */
class NewLeadNearbyMail extends NoticeMail
{
    public function __construct(
        public string $leadType,
        public string $place,
        public int $price,
        public string $leadUrl,
    ) {}

    public function subjectLine(): string
    {
        return "New {$this->leadType} lead near you".($this->place === '' ? '' : ": {$this->place}");
    }

    protected function lines(): array
    {
        return [
            'A new lead is available in your area. The contact details are shown after you buy it.',
            'To stop these alerts, switch them off on your Account info page: '.route('account.index'),
        ];
    }

    protected function details(): array
    {
        return [
            'Type' => $this->leadType,
            'Location' => $this->place,
            'Price' => '$'.$this->price,
        ];
    }

    protected function button(): ?array
    {
        return ['label' => 'View lead', 'url' => $this->leadUrl];
    }
}
