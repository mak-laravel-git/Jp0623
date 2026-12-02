<?php

namespace App\Services;

use App\Support\MailRecipientFilter;
use Closure;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * The one way the app queues notification emails.
 *
 * Two promises: a mail is only queued after the surrounding database transaction has committed, and
 * a mail problem never makes the action that triggered it fail.
 */
class NotificationMailer
{
    /** Confirmations a public form may send to one address per hour. */
    public const PUBLIC_CONFIRMATIONS_PER_HOUR = 3;

    public function __construct(private NotificationSettingsService $settings) {}

    public function toUser(?string $email, Mailable $mail): void
    {
        $email = trim((string) $email);

        if ($email === '' || MailRecipientFilter::isBlocked($email)) {
            return;
        }

        $this->afterCommit(function () use ($email, $mail): void {
            Mail::to($email)->queue($mail);
        });
    }

    /**
     * @param  string|null  $eventRecipient  The event's own `.env` address, used when nothing is saved in the dashboard.
     */
    public function toAdmins(Mailable $mail, ?string $eventRecipient = null): void
    {
        $this->afterCommit(function () use ($mail, $eventRecipient): void {
            $recipients = $this->settings->recipients($eventRecipient);

            if ($recipients === []) {
                Log::warning('Admin notification not sent: no notification email is configured.', [
                    'mail' => $mail::class,
                ]);

                return;
            }

            foreach ($recipients as $recipient) {
                // A copy each: adding a recipient changes the mailable.
                Mail::to($recipient)->queue(clone $mail);
            }
        });
    }

    /**
     * For someone who typed their address into a public form. Limited per address, so the form cannot
     * be used to flood somebody's inbox.
     */
    public function toPublicSender(?string $email, Mailable $mail): void
    {
        $email = trim((string) $email);

        if ($email === '' || MailRecipientFilter::isBlocked($email)) {
            return;
        }

        $this->afterCommit(function () use ($email, $mail): void {
            RateLimiter::attempt(
                'public-confirmation:'.sha1(Str::lower($email)),
                self::PUBLIC_CONFIRMATIONS_PER_HOUR,
                function () use ($email, $mail): void {
                    Mail::to($email)->queue($mail);
                },
                3600,
            );
        });
    }

    private function afterCommit(Closure $send): void
    {
        DB::afterCommit(function () use ($send): void {
            try {
                $send();
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
