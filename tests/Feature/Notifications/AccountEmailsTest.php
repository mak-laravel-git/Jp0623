<?php

use App\Enums\RoleEnum;
use App\Mail\AccountEmailOtpMail;
use App\Mail\Notices\AccountCreatedMail;
use App\Mail\Notices\AccountSecurityMail;
use App\Mail\Notices\AdminCardRefundFailedMail;
use App\Mail\Notices\AdminLeadSoldMail;
use App\Mail\Notices\AdminMembershipPaymentFailedMail;
use App\Mail\Notices\AdminNewMemberMail;
use App\Mail\Notices\AdminNewRequestMail;
use App\Mail\Notices\CardRefundCompletedMail;
use App\Mail\Notices\LeadPaymentFailedMail;
use App\Mail\Notices\LeadReturnReceivedMail;
use App\Mail\Notices\LeadReturnRejectedMail;
use App\Mail\Notices\MembershipAutoRenewChangedMail;
use App\Mail\Notices\MembershipCustomPriceRemovedMail;
use App\Mail\Notices\MembershipEndedMail;
use App\Mail\Notices\MembershipPaymentFailedMail;
use App\Mail\Notices\MembershipPaymentReceivedMail;
use App\Mail\Notices\MembershipPriceChangedMail;
use App\Mail\Notices\NewLeadNearbyMail;
use App\Mail\Notices\NotificationTestMail;
use App\Mail\Notices\RequestReceivedMail;
use App\Mail\Notices\RouteInquiryConfirmationMail;
use App\Mail\Notices\WelcomeMemberMail;
use App\Models\User;
use App\Support\RegisterOtp;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use PragmaRX\Google2FA\Google2FA;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    config(['notifications.admin_email' => 'admin@example.com', 'services.twilio.enabled' => false]);
    Mail::fake();

    $this->admin = User::factory()->create();
    $this->admin->assignRole(RoleEnum::SUPER_ADMIN->value);
});

function assertSecurityMail(string $event, string $to): void
{
    Mail::assertQueued(AccountSecurityMail::class, fn (AccountSecurityMail $mail): bool => $mail->event === $event && $mail->hasTo($to));
}

test('changing the email warns the old address', function () {
    $member = makeOperator();
    $oldEmail = $member->email;

    $this->actingAs($member)->post(route('account.email.code'), ['email' => 'new@example.com', 'current_password' => 'password']);
    $code = Mail::sent(AccountEmailOtpMail::class)->sole()->code;

    $this->actingAs($member)->put(route('account.email.update'), ['email' => 'new@example.com', 'code' => $code])->assertSessionHasNoErrors();

    assertSecurityMail(AccountSecurityMail::EMAIL_CHANGED, $oldEmail);
});

test('changing the password from the account warns the owner', function () {
    $member = makeOperator();

    $this->actingAs($member)->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'brand-new-password',
        'password_confirmation' => 'brand-new-password',
    ])->assertSessionHasNoErrors();

    assertSecurityMail(AccountSecurityMail::PASSWORD_CHANGED, $member->email);
});

test('resetting a forgotten password warns the owner', function () {
    $member = makeOperator();

    $this->post(route('password.update'), [
        'token' => Password::broker()->createToken($member),
        'email' => $member->email,
        'password' => 'brand-new-password',
        'password_confirmation' => 'brand-new-password',
    ])->assertSessionHasNoErrors();

    assertSecurityMail(AccountSecurityMail::PASSWORD_CHANGED, $member->email);
});

test('changing the phone warns the member, saving the same one does not', function () {
    $member = makeOperator(['phone' => '7135550000']);

    $this->actingAs($member)->put(route('account.phone.update'), ['phone' => '7135550000', 'current_password' => 'password']);
    Mail::assertNotQueued(AccountSecurityMail::class);

    $this->actingAs($member)->put(route('account.phone.update'), ['phone' => '7135559999', 'current_password' => 'password']);
    assertSecurityMail(AccountSecurityMail::PHONE_CHANGED, $member->email);
});

test('turning two factor on and off warns the owner', function () {
    $member = makeOperator();
    $confirmed = ['auth.password_confirmed_at' => time()];

    $this->actingAs($member)->withSession($confirmed)->post(route('two-factor.enable'))->assertSessionHasNoErrors();

    $code = app(Google2FA::class)->getCurrentOtp(decrypt($member->refresh()->two_factor_secret));

    $this->actingAs($member)->withSession($confirmed)->post(route('two-factor.confirm'), ['code' => $code])->assertSessionHasNoErrors();
    assertSecurityMail(AccountSecurityMail::TWO_FACTOR_ENABLED, $member->email);

    $this->actingAs($member)->withSession($confirmed)->delete(route('two-factor.disable'))->assertSessionHasNoErrors();
    assertSecurityMail(AccountSecurityMail::TWO_FACTOR_DISABLED, $member->email);
});

test('clearing an unfinished two factor setup sends nothing', function () {
    $member = makeOperator();
    $member->forceFill(['two_factor_secret' => encrypt('secret')])->save();

    app(DisableTwoFactorAuthentication::class)($member);

    Mail::assertNotQueued(AccountSecurityMail::class);
});

test('a new account made by an admin is emailed without a password', function () {
    $this->actingAs($this->admin)->post(route('admin.admin-management.store'), [
        'name' => 'New Admin',
        'email' => 'newadmin@example.com',
        'password' => 'S3cret-password!',
        'password_confirmation' => 'S3cret-password!',
    ])->assertSessionHasNoErrors();

    Mail::assertQueued(AccountCreatedMail::class, fn (AccountCreatedMail $mail): bool => $mail->hasTo('newadmin@example.com') && $mail->isAdmin);
    expect(Mail::queued(AccountCreatedMail::class)->sole()->render())->not->toContain('S3cret-password!');
});

test('an admin changing an email and password warns both addresses', function () {
    $user = User::factory()->create(['email' => 'old@example.com']);
    $user->assignRole(RoleEnum::ADMIN->value);

    $this->actingAs($this->admin)->put(route('admin.admin-management.update', $user), [
        'name' => $user->name,
        'email' => 'changed@example.com',
        'password' => 'S3cret-password!',
        'password_confirmation' => 'S3cret-password!',
    ])->assertSessionHasNoErrors();

    assertSecurityMail(AccountSecurityMail::EMAIL_CHANGED, 'old@example.com');
    assertSecurityMail(AccountSecurityMail::EMAIL_CHANGED, 'changed@example.com');
    assertSecurityMail(AccountSecurityMail::PASSWORD_CHANGED, 'changed@example.com');
});

test('saving a user without changing email or password sends nothing', function () {
    $user = User::factory()->create();
    $user->assignRole(RoleEnum::ADMIN->value);

    $this->actingAs($this->admin)
        ->put(route('admin.admin-management.update', $user), ['name' => 'Renamed', 'email' => $user->email])
        ->assertSessionHasNoErrors();

    Mail::assertNothingQueued();
});

test('an admin deleting an account tells its owner', function () {
    $user = User::factory()->create(['email' => 'gone@example.com']);
    $user->assignRole(RoleEnum::ADMIN->value);

    $this->actingAs($this->admin)->delete(route('admin.admin-management.destroy', $user));

    assertSecurityMail(AccountSecurityMail::ACCOUNT_DELETED, 'gone@example.com');
});

test('a new member is welcomed once, when the email is first verified', function () {
    $member = makeOperator(['email_code_confirmed_at' => null]);
    $member->forceFill(['email_verified_at' => null])->save();

    foreach (range(1, 2) as $attempt) {
        RegisterOtp::store($member->email, '123456');
        $this->actingAs($member)->postJson(route('register.otp.verify'), ['email_otp' => '123456'])->assertOk();
    }

    Mail::assertQueued(WelcomeMemberMail::class, 1);
    Mail::assertQueued(AdminNewMemberMail::class, fn (AdminNewMemberMail $mail): bool => $mail->hasTo('admin@example.com') && $mail->memberEmail === $member->email);
});

test('every notification email renders', function () {
    $mails = [
        new NotificationTestMail,
        new RequestReceivedMail('vending'),
        new AdminNewRequestMail('Title', ['Name' => 'Jane'], 'https://example.com'),
        new NewLeadNearbyMail('vending', 'Houston, TX', 100, 'https://example.com'),
        new RouteInquiryConfirmationMail('R-1', 'Houston'),
        new LeadReturnReceivedMail('V-1'),
        new LeadReturnRejectedMail('V-1', 'No'),
        new LeadPaymentFailedMail('V-1', 100, 20),
        new AdminLeadSoldMail('V-1', 'Jane', 'jane@example.com', 100, 0),
        new AdminCardRefundFailedMail('V-1', 'Jane', 100, 'Declined'),
        new CardRefundCompletedMail('V-1', 100),
        new MembershipPaymentReceivedMail(true, 29, 'May 1, 2027', 1),
        new MembershipPaymentFailedMail(29),
        new AdminMembershipPaymentFailedMail('Jane', 'jane@example.com', 29, 'Declined'),
        new MembershipAutoRenewChangedMail(false, 'May 1, 2027'),
        new MembershipEndedMail,
        new MembershipPriceChangedMail(false, 39, null),
        new MembershipCustomPriceRemovedMail(29, null),
        new AccountSecurityMail(AccountSecurityMail::ACCOUNT_DELETED),
        new AccountCreatedMail('jane@example.com', false),
        new WelcomeMemberMail('Jane'),
        new AdminNewMemberMail(1, 'Jane', 'jane@example.com', 'Co', 'Houston'),
    ];

    // Every class in the folder is covered, so a new mail cannot be left untested.
    expect(count($mails))->toBe(count(glob(app_path('Mail/Notices/*.php'))) - 1);

    foreach ($mails as $mail) {
        expect($mail->render())->toContain('Thanks,')
            ->and($mail->envelope()->subject)->not->toBeEmpty();
    }
});
