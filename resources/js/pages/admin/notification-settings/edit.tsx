import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    BellRing,
    Plus,
    Save,
    Send,
    Trash2,
} from 'lucide-react';
import { AdminPageHeader } from '@/components/admin/admin-page-header';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import notificationSettings from '@/routes/admin/notification-settings';
import type { AdminNotificationSettings } from '@/types/admin';

type NotificationSettingsEditProps = {
    settings: AdminNotificationSettings;
    maxRecipients: number;
};

export default function NotificationSettingsEdit({
    settings,
    maxRecipients,
}: NotificationSettingsEditProps) {
    const form = useForm(notificationSettings.update(), {
        admin_emails: settings.emails.length > 0 ? settings.emails : [''],
    });
    const errors = form.errors as Record<string, string | undefined>;
    const { queue } = settings;

    function setEmail(index: number, value: string) {
        form.setData(
            'admin_emails',
            form.data.admin_emails.map((email, position) =>
                position === index ? value : email,
            ),
        );
    }

    function removeEmail(index: number) {
        const rest = form.data.admin_emails.filter(
            (_, position) => position !== index,
        );

        form.setData('admin_emails', rest.length > 0 ? rest : ['']);
        form.clearErrors();
    }

    function handleSubmit(event: React.FormEvent) {
        event.preventDefault();

        if (!form.processing) {
            form.submit({ preserveScroll: true });
        }
    }

    return (
        <>
            <Head title="Email notifications" />

            <div className="w-full space-y-6 px-4 py-6 sm:px-6 lg:px-8">
                <AdminPageHeader
                    title="Email notifications"
                    description="Where the site sends its admin emails: new requests, lead returns, route inquiries, lead sales, new members and payment problems."
                    icon={BellRing}
                />

                {settings.source === 'missing' ? (
                    <Warning>
                        No admin email is set, so admin notifications are not
                        sent. Add an address below.
                    </Warning>
                ) : null}

                {queue.waiting > 0 ? (
                    <Warning>
                        {queue.waiting} queued job(s) have been waiting for more
                        than 10 minutes. Check that the queue worker (php
                        artisan queue:work) is running on the server.
                    </Warning>
                ) : null}

                {queue.failed > 0 ? (
                    <Warning>
                        {queue.failed} queued job(s) have failed. Some emails
                        may not have been sent; check the mail server settings.
                    </Warning>
                ) : null}

                <form
                    onSubmit={handleSubmit}
                    className="max-w-xl space-y-4 rounded-xl border bg-card p-5 shadow-sm"
                >
                    <div className="space-y-1">
                        <Label>Admin email addresses</Label>
                        <p className="text-xs text-muted-foreground">
                            Up to {maxRecipients}. Every admin notification goes
                            to all of them.
                            {settings.source === 'env'
                                ? ` Nothing is saved here yet, so the address from .env is used: ${settings.fallback_emails.join(', ')}.`
                                : ''}
                        </p>
                    </div>

                    {form.data.admin_emails.map((email, index) => (
                        <div key={index} className="space-y-1">
                            <div className="flex gap-2">
                                <Input
                                    type="email"
                                    aria-label={`Admin email ${index + 1}`}
                                    value={email}
                                    onChange={(event) =>
                                        setEmail(index, event.target.value)
                                    }
                                    placeholder="name@company.com"
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    aria-label={`Remove email ${index + 1}`}
                                    onClick={() => removeEmail(index)}
                                >
                                    <Trash2 className="h-4 w-4" />
                                </Button>
                            </div>
                            <InputError
                                message={errors[`admin_emails.${index}`]}
                            />
                        </div>
                    ))}

                    <InputError message={errors.admin_emails} />

                    <div className="flex flex-wrap items-center gap-3">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={
                                form.data.admin_emails.length >= maxRecipients
                            }
                            onClick={() =>
                                form.setData('admin_emails', [
                                    ...form.data.admin_emails,
                                    '',
                                ])
                            }
                        >
                            <Plus className="h-4 w-4" /> Add address
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            <Save className="h-4 w-4" />
                            {form.processing ? 'Saving…' : 'Save'}
                        </Button>
                    </div>

                    {settings.updated_at ? (
                        <p className="text-xs text-muted-foreground">
                            Last saved{' '}
                            {new Date(settings.updated_at).toLocaleString(
                                undefined,
                                { dateStyle: 'medium', timeStyle: 'short' },
                            )}
                            {settings.updated_by
                                ? ` by ${settings.updated_by}`
                                : ''}
                        </p>
                    ) : null}
                </form>

                <div className="max-w-xl space-y-3 rounded-xl border bg-card p-5 shadow-sm">
                    <h2 className="text-lg font-semibold">Test</h2>
                    <p className="text-sm text-muted-foreground">
                        Sends a test email to the saved addresses right away,
                        and shows the error if the mail server refuses it. Save
                        first.
                    </p>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() =>
                            router.post(
                                notificationSettings.test().url,
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <Send className="h-4 w-4" /> Send test email
                    </Button>
                </div>
            </div>
        </>
    );
}

function Warning({ children }: { children: React.ReactNode }) {
    return (
        <p className="flex max-w-xl items-start gap-2 rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm text-amber-800 dark:text-amber-200">
            <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
            <span>{children}</span>
        </p>
    );
}

NotificationSettingsEdit.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Email notifications', href: notificationSettings.edit() },
    ],
};
