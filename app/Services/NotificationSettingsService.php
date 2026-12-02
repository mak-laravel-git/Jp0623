<?php

namespace App\Services;

use App\Mail\Notices\NotificationTestMail;
use App\Models\NotificationSetting;
use App\Models\User;
use App\Support\MailRecipientFilter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Where admin notification emails go, and whether queued mail is moving.
 */
class NotificationSettingsService
{
    public const MAX_RECIPIENTS = 5;

    /** A queued job waiting longer than this suggests no queue worker is running. */
    private const STUCK_AFTER_SECONDS = 600;

    /**
     * The addresses admin notifications are sent to: the ones saved in the dashboard, otherwise the
     * event's own `.env` address (kept for older setups), otherwise `ADMIN_NOTIFICATION_EMAIL`.
     *
     * @return list<string>
     */
    public function recipients(?string $eventRecipient = null): array
    {
        $saved = $this->savedEmails();

        if ($saved !== []) {
            return $saved;
        }

        $fromEvent = $this->split($eventRecipient);

        return $fromEvent !== [] ? $fromEvent : $this->split(config('notifications.admin_email'));
    }

    /**
     * @param  list<string>  $emails
     */
    public function update(array $emails, User $admin): void
    {
        $setting = NotificationSetting::query()->first() ?? new NotificationSetting;

        $setting->fill([
            'admin_emails' => $emails === [] ? null : array_values($emails),
            'updated_by' => $admin->id,
        ])->save();
    }

    /**
     * @return array{
     *     emails: list<string>,
     *     fallback_emails: list<string>,
     *     source: 'admin'|'env'|'missing',
     *     queue: array{waiting: int, failed: int},
     *     updated_at: string|null,
     *     updated_by: string|null
     * }
     */
    public function summary(): array
    {
        $setting = NotificationSetting::query()->with('updater:id,name')->first();
        $saved = $this->savedEmails();
        $fallback = $this->split(config('notifications.admin_email'));

        return [
            'emails' => $saved,
            'fallback_emails' => $fallback,
            'source' => $saved !== [] ? 'admin' : ($fallback !== [] ? 'env' : 'missing'),
            'queue' => $this->queueHealth(),
            'updated_at' => $setting?->updated_at->toIso8601String(),
            'updated_by' => $setting?->updater?->name,
        ];
    }

    /**
     * Send a test message right away, so a mail server problem is shown to the admin.
     *
     * @return array{ok: bool, message: string}
     */
    public function sendTest(): array
    {
        $recipients = $this->recipients();

        if ($recipients === []) {
            return ['ok' => false, 'message' => 'Add an email address first, then send the test.'];
        }

        if (MailRecipientFilter::keep($recipients) === []) {
            return ['ok' => false, 'message' => 'These addresses are blocked as fake or test addresses, so no email can be sent to them.'];
        }

        try {
            Mail::to($recipients)->sendNow(new NotificationTestMail);
        } catch (Throwable $exception) {
            report($exception);

            return ['ok' => false, 'message' => 'The email could not be sent: '.mb_substr($exception->getMessage(), 0, 200)];
        }

        return ['ok' => true, 'message' => 'Test email sent to '.implode(', ', $recipients).'.'];
    }

    /**
     * Jobs that have been waiting too long, and jobs that failed (database queue only).
     *
     * @return array{waiting: int, failed: int}
     */
    private function queueHealth(): array
    {
        try {
            $waiting = config('queue.default') === 'database'
                ? DB::table((string) config('queue.connections.database.table', 'jobs'))
                    ->whereNull('reserved_at')
                    ->where('available_at', '<=', now()->subSeconds(self::STUCK_AFTER_SECONDS)->getTimestamp())
                    ->count()
                : 0;

            $failed = DB::table((string) config('queue.failed.table', 'failed_jobs'))->count();
        } catch (Throwable $exception) {
            report($exception);

            return ['waiting' => 0, 'failed' => 0];
        }

        return ['waiting' => $waiting, 'failed' => $failed];
    }

    /**
     * @return list<string>
     */
    private function savedEmails(): array
    {
        return array_values(NotificationSetting::query()->first()?->admin_emails ?? []);
    }

    /**
     * @return list<string>
     */
    private function split(mixed $addresses): array
    {
        if (! is_string($addresses)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $addresses))));
    }
}
