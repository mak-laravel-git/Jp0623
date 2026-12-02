<?php

use App\Enums\RoleEnum;
use App\Mail\Notices\NotificationTestMail;
use App\Models\User;
use App\Services\NotificationMailer;
use App\Services\NotificationSettingsService;
use App\Support\MailRecipientFilter;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    // phpunit.xml blocks nothing, so the other tests can use example.com; these tests turn the default list on.
    config(['notifications.blocked_domains' => 'dev.com,example.com,example.net,example.org,example,test,invalid,local,localhost']);
    config(['notifications.blocked_addresses' => 'blocked-person@gmail.com']);
    Mail::mailer('array')->getSymfonyTransport()->flush();
});

function sentRecipients(): array
{
    return Mail::mailer('array')->getSymfonyTransport()->messages()
        ->map(fn ($sent) => implode(',', array_map(fn ($a) => $a->getAddress(), $sent->getOriginalMessage()->getTo())))
        ->all();
}

test('fake and demo addresses are recognised, real ones are not', function (string $address, bool $blocked) {
    expect(MailRecipientFilter::isBlocked($address))->toBe($blocked);
})->with([
    'seeded demo user' => ['user@dev.com', true],
    'upper case' => ['Admin@DEV.com', true],
    'subdomain' => ['someone@mail.example.com', true],
    'example.org' => ['a@example.org', true],
    'reserved .test' => ['a@shop.test', true],
    'localhost' => ['a@localhost', true],
    'listed exactly' => ['Blocked-Person@gmail.com', true],
    'a real gmail address' => ['someone@gmail.com', false],
    'a company address' => ['info@vendingmachinelocationsforsale.com', false],
    'a domain that only ends the same' => ['a@notdev.com', false],
    'a name that contains dev.com' => ['dev.com@gmail.com', false],
]);

test('with the setting empty nothing is blocked', function () {
    config(['notifications.blocked_domains' => '', 'notifications.blocked_addresses' => '']);

    expect(MailRecipientFilter::isBlocked('user@dev.com'))->toBeFalse();
});

test('no email is sent to a fake address, whatever sends it', function () {
    Password::sendResetLink(['email' => 'user@dev.com']);
    app(NotificationMailer::class)->toUser('user@dev.com', new NotificationTestMail);
    Mail::to('admin@dev.com')->send(new NotificationTestMail);
    Mail::to('blocked-person@gmail.com')->send(new NotificationTestMail);

    expect(sentRecipients())->toBe([]);
});

test('real addresses still receive their mail', function () {
    Mail::to('someone@gmail.com')->send(new NotificationTestMail);

    expect(sentRecipients())->toBe(['someone@gmail.com']);
});

test('a message to a fake and a real address only reaches the real one', function () {
    Mail::to(['user@dev.com', 'someone@gmail.com'])->send(new NotificationTestMail);

    expect(sentRecipients())->toBe(['someone@gmail.com']);
});

test('a queued mail to a fake address finishes without sending', function () {
    // Straight to the queue: the guard in the app's mailer is skipped, so only the last check protects this.
    Mail::to('user@dev.com')->queue(new NotificationTestMail);

    expect(sentRecipients())->toBe([]);
});

test('a password reset still works for a real member', function () {
    $member = makeOperator();
    $member->update(['email' => 'real.member@gmail.com']);

    Password::sendResetLink(['email' => 'real.member@gmail.com']);

    expect(sentRecipients())->toBe(['real.member@gmail.com']);
});

test('a fake admin address cannot be saved and the test mail says why', function () {
    $admin = User::factory()->create();
    $admin->assignRole(RoleEnum::SUPER_ADMIN->value);

    $this->actingAs($admin)
        ->put(route('admin.notification-settings.update'), ['admin_emails' => ['boss@dev.com']])
        ->assertSessionHasErrors('admin_emails.0');

    config(['notifications.admin_email' => 'boss@dev.com']);

    $result = app(NotificationSettingsService::class)->sendTest();

    expect($result['ok'])->toBeFalse()->and($result['message'])->toContain('blocked');
    expect(sentRecipients())->toBe([]);
});
