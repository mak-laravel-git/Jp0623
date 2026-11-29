<?php

namespace App\Mail\Notices;

/**
 * Sent from Admin > Email notifications to check that mail is working.
 */
class NotificationTestMail extends NoticeMail
{
    public function subjectLine(): string
    {
        return 'Test email from '.config('app.name');
    }

    protected function lines(): array
    {
        return ['This is a test email. If you are reading it, notification emails are working.'];
    }
}
