<?php

namespace App\Mail\Notices;

/**
 * Tells the admins that a public form was sent.
 */
class AdminNewRequestMail extends NoticeMail
{
    /**
     * @param  array<string, string|null>  $fields
     */
    public function __construct(
        public string $title,
        public array $fields,
        public string $adminUrl,
    ) {}

    public function subjectLine(): string
    {
        return $this->title;
    }

    protected function lines(): array
    {
        return ['A new submission arrived on the website.'];
    }

    protected function details(): array
    {
        return $this->fields;
    }

    protected function button(): ?array
    {
        return ['label' => 'Open in admin', 'url' => $this->adminUrl];
    }
}
