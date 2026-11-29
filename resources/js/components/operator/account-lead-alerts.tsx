import { router } from '@inertiajs/react';
import { useState } from 'react';
import { updateLeadAlerts } from '@/actions/App/Http/Controllers/Operator/AccountController';
import Heading from '@/components/heading';

export default function AccountLeadAlerts({ enabled }: { enabled: boolean }) {
    const [saving, setSaving] = useState(false);

    function handleChange(checked: boolean) {
        router.visit(updateLeadAlerts(), {
            data: { email_lead_alerts: checked },
            preserveScroll: true,
            onStart: () => setSaving(true),
            onFinish: () => setSaving(false),
        });
    }

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title="Email alerts"
                description="Choose whether we email you about new leads"
            />

            <label className="flex items-start gap-2 text-sm">
                <input
                    type="checkbox"
                    className="mt-1"
                    checked={enabled}
                    disabled={saving}
                    onChange={(event) => handleChange(event.target.checked)}
                />
                <span>Email me about new leads near my primary city.</span>
            </label>
        </div>
    );
}
