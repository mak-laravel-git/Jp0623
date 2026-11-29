<?php

namespace App\Mail\Notices;

/**
 * Tells the admins that a new member registered.
 */
class AdminNewMemberMail extends NoticeMail
{
    public function __construct(
        public int $userId,
        public string $memberName,
        public string $memberEmail,
        public ?string $company,
        public ?string $city,
    ) {}

    public function subjectLine(): string
    {
        return "New member: {$this->memberName}";
    }

    protected function lines(): array
    {
        return ['A new member registered and verified their email.'];
    }

    protected function details(): array
    {
        return [
            'Name' => $this->memberName,
            'Email' => $this->memberEmail,
            'Company' => $this->company,
            'City' => $this->city,
        ];
    }

    protected function button(): ?array
    {
        return ['label' => 'View member', 'url' => route('admin.user-management.show', $this->userId)];
    }
}
