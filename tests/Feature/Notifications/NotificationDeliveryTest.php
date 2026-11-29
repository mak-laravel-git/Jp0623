<?php

use App\Enums\RoleEnum;
use App\Mail\Notices\AccountSecurityMail;
use App\Mail\Notices\NotificationTestMail;
use App\Mail\Notices\RequestReceivedMail;
use App\Models\NotificationSetting;
use App\Models\User;
use App\Services\NotificationMailer;
use App\Services\NotificationSettingsService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);

    $this->admin = User::factory()->create();
    $this->admin->assignRole(RoleEnum::SUPER_ADMIN->value);
});

test('admin notifications go to the saved addresses, then the event address, then the general env one', function () {
    $settings = app(NotificationSettingsService::class);
    config(['notifications.admin_email' => 'general@example.com, second@example.com']);

    expect($settings->recipients())->toBe(['general@example.com', 'second@example.com'])
        ->and($settings->recipients('event@example.com'))->toBe(['event@example.com']);

    $settings->update(['saved@example.com'], $this->admin);

    expect($settings->recipients('event@example.com'))->toBe(['saved@example.com']);
});

test('each admin gets their own copy', function () {
    Mail::fake();
    app(NotificationSettingsService::class)->update(['one@example.com', 'two@example.com'], $this->admin);

    app(NotificationMailer::class)->toAdmins(new NotificationTestMail);

    Mail::assertQueuedCount(2);
    Mail::assertQueued(NotificationTestMail::class, fn (NotificationTestMail $mail): bool => $mail->hasTo('two@example.com') && ! $mail->hasTo('one@example.com'));
});

test('nothing is sent to admins when no address is configured', function () {
    Mail::fake();

    app(NotificationMailer::class)->toAdmins(new NotificationTestMail);

    Mail::assertNothingQueued();
});

test('a mail problem never reaches the caller', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('Mail server unavailable'));
    config(['notifications.admin_email' => 'admin@example.com']);

    app(NotificationMailer::class)->toUser('member@example.com', new NotificationTestMail);
    app(NotificationMailer::class)->toAdmins(new NotificationTestMail);
})->throwsNoExceptions();

test('no mail is queued when the surrounding transaction is rolled back', function () {
    Mail::fake();

    rescue(fn () => DB::transaction(function (): void {
        app(NotificationMailer::class)->toUser('member@example.com', new NotificationTestMail);

        throw new RuntimeException('Something else failed');
    }), report: false);

    Mail::assertNothingQueued();
});

test('a public form can only confirm to one address a few times an hour', function () {
    Mail::fake();

    foreach (range(1, 5) as $attempt) {
        app(NotificationMailer::class)->toPublicSender('Victim@example.com', new RequestReceivedMail(RequestReceivedMail::CONTACT));
    }

    app(NotificationMailer::class)->toPublicSender('other@example.com', new RequestReceivedMail(RequestReceivedMail::CONTACT));

    Mail::assertQueuedCount(NotificationMailer::PUBLIC_CONFIRMATIONS_PER_HOUR + 1);
});

test('typed text cannot become a link or markup in an email', function () {
    $mail = new AccountSecurityMail(AccountSecurityMail::PHONE_CHANGED, "[click](https://evil.example)\n\n# Big <a href=\"https://evil.example\">x</a>");

    $html = $mail->render();

    // No anchor was made from either form: both show as the characters that were typed.
    expect($html)->not->toContain('<a href="https://evil.example"')
        ->not->toContain('<a href=\'https://evil.example\'')
        ->toContain('[click](https://evil.example)')
        ->toContain('&lt;a href=');
});

test('only an admin with permission can see or change the notification settings', function () {
    $this->get(route('admin.notification-settings.edit'))->assertRedirect(route('login'));

    $member = makeOperator();

    $this->actingAs($member)->get(route('admin.notification-settings.edit'))->assertForbidden();
    $this->actingAs($member)->put(route('admin.notification-settings.update'), ['admin_emails' => ['x@example.com']])->assertForbidden();
    $this->actingAs($member)->post(route('admin.notification-settings.test'))->assertForbidden();

    expect(NotificationSetting::query()->count())->toBe(0);
});

test('the admin saves addresses, empty rows are dropped, and the page shows them', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.notification-settings.update'), ['admin_emails' => [' ops@example.com ', '', 'boss@example.com']])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->admin)
        ->get(route('admin.notification-settings.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/notification-settings/edit')
            ->where('settings.emails', ['ops@example.com', 'boss@example.com'])
            ->where('settings.source', 'admin'));
});

test('bad or too many addresses are refused', function (array $emails) {
    $this->actingAs($this->admin)
        ->put(route('admin.notification-settings.update'), ['admin_emails' => $emails])
        ->assertSessionHasErrors();

    expect(NotificationSetting::query()->count())->toBe(0);
})->with([
    'not an email' => [['nope']],
    'repeated' => [['a@example.com', 'A@example.com']],
    'six' => [['1@x.com', '2@x.com', '3@x.com', '4@x.com', '5@x.com', '6@x.com']],
]);

test('the test button sends straight away', function () {
    Mail::fake();
    app(NotificationSettingsService::class)->update(['ops@example.com'], $this->admin);

    $this->actingAs($this->admin)->post(route('admin.notification-settings.test'))->assertRedirect();

    Mail::assertSent(NotificationTestMail::class, fn (NotificationTestMail $mail): bool => $mail->hasTo('ops@example.com'));
});

test('the test reports a mail server error', function () {
    app(NotificationSettingsService::class)->update(['ops@example.com'], $this->admin);
    Mail::shouldReceive('to')->andThrow(new RuntimeException('Connection refused'));

    $result = app(NotificationSettingsService::class)->sendTest();

    expect($result['ok'])->toBeFalse()->and($result['message'])->toContain('Connection refused');
});
