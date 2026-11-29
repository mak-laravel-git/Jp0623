<?php

namespace App\Mail\Notices;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

/**
 * A short notification email: a heading, a few lines, an optional list of details and a button.
 *
 * Subclasses carry plain values only (never models), so a queued mail still sends after the record
 * it is about has changed or been deleted.
 */
abstract class NoticeMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 30, 60];

    abstract public function subjectLine(): string;

    /**
     * @return list<string>
     */
    abstract protected function lines(): array;

    protected function heading(): string
    {
        return $this->subjectLine();
    }

    protected function greeting(): ?string
    {
        return null;
    }

    /**
     * Label => value rows. Empty values are left out.
     *
     * @return array<string, string|int|null>
     */
    protected function details(): array
    {
        return [];
    }

    /**
     * @return array{label: string, url: string}|null
     */
    protected function button(): ?array
    {
        return null;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: Str::limit($this->clean($this->subjectLine()), 150));
    }

    public function content(): Content
    {
        $details = array_filter(
            array_map(fn (string|int|null $value): string => $this->clean((string) $value), $this->details()),
            fn (string $value): bool => $value !== '',
        );

        $greeting = $this->greeting();

        return new Content(
            markdown: 'mail.notice',
            with: [
                'noticeHeading' => $this->clean($this->heading()),
                'noticeGreeting' => $greeting === null ? null : $this->clean($greeting),
                'noticeLines' => array_map(fn (string $line): string => $this->clean($line), $this->lines()),
                'noticeDetails' => $details,
                'noticeButton' => $this->button(),
            ],
        );
    }

    /**
     * Values are kept on one line, so typed text cannot start a new Markdown block.
     */
    private function clean(string $value): string
    {
        return Str::squish($value);
    }
}
