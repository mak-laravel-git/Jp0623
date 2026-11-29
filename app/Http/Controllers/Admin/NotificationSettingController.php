<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NotificationSetting\UpdateNotificationSettingsRequest;
use App\Services\NotificationSettingsService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class NotificationSettingController extends Controller
{
    public function __construct(private NotificationSettingsService $settings) {}

    public function edit(): Response
    {
        return Inertia::render('admin/notification-settings/edit', [
            'settings' => $this->settings->summary(),
            'maxRecipients' => NotificationSettingsService::MAX_RECIPIENTS,
        ]);
    }

    public function update(UpdateNotificationSettingsRequest $request): RedirectResponse
    {
        $this->settings->update($request->validated('admin_emails', []), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Notification settings saved.']);

        return redirect()->back();
    }

    /**
     * Send a test message to the addresses in effect.
     */
    public function test(): RedirectResponse
    {
        $result = $this->settings->sendTest();

        Inertia::flash('toast', ['type' => $result['ok'] ? 'success' : 'error', 'message' => $result['message']]);

        return redirect()->back();
    }
}
