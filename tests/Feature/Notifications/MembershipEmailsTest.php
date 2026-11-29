<?php

use App\Enums\RoleEnum;
use App\Mail\Notices\AdminMembershipPaymentFailedMail;
use App\Mail\Notices\MembershipAutoRenewChangedMail;
use App\Mail\Notices\MembershipCustomPriceRemovedMail;
use App\Mail\Notices\MembershipEndedMail;
use App\Mail\Notices\MembershipPaymentFailedMail;
use App\Mail\Notices\MembershipPaymentReceivedMail;
use App\Mail\Notices\MembershipPriceChangedMail;
use App\Models\MembershipSetting;
use App\Models\OperatorMembership;
use App\Models\User;
use App\Services\MembershipPricingService;
use App\Services\MembershipSettingsService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([PermissionSeeder::class, RoleSeeder::class]);
    Sleep::fake();
    Http::preventStrayRequests();
    configureSquare();
    config(['notifications.admin_email' => 'admin@example.com']);
    Mail::fake();
    membershipMailMode(MembershipSetting::MODE_PAID, 29);

    $this->admin = User::factory()->create();
    $this->admin->assignRole(RoleEnum::SUPER_ADMIN->value);
});

function membershipMailMode(string $mode, int $price): void
{
    app(MembershipSettingsService::class)->update(['mode' => $mode, 'monthly_price' => $price, 'grace_days' => 0]);
}

function fakeMembershipMailSquare(bool $declined = false): void
{
    fakeSquareHttp([
        'connect.squareupsandbox.com/v2/customers' => Http::response(['customer' => ['id' => 'CUST-1']]),
        'connect.squareupsandbox.com/v2/cards' => Http::response(['card' => ['id' => 'CARD-1', 'card_brand' => 'VISA', 'last_4' => '4242']]),
        'connect.squareupsandbox.com/v2/payments' => $declined
            ? Http::response(['errors' => [['category' => 'PAYMENT_METHOD_ERROR', 'code' => 'CARD_DECLINED', 'detail' => 'Card declined.']]], 400)
            : fn (Request $request) => Http::response(['payment' => squarePaymentObject(null, [
                'id' => 'PAY-'.$request['reference_id'],
                'reference_id' => $request['reference_id'],
                'amount_money' => ['amount' => $request['amount_money']['amount']],
            ])]),
    ]);
}

/**
 * @return array{0: User, 1: OperatorMembership}
 */
function payingMember(array $membership = []): array
{
    $member = makeOperator();

    return [$member, OperatorMembership::factory()->active()->create($membership + [
        'user_id' => $member->id,
        'monthly_price' => 29,
        'square_customer_id' => 'CUST-1',
        'square_card_id' => 'CARD-1',
    ])];
}

test('buying a membership emails a receipt', function () {
    fakeMembershipMailSquare();
    $member = makeOperator();

    $this->actingAs($member)->post(route('subscription.checkout'), ['source_id' => 'cnon:ok'])->assertSessionHasNoErrors();

    Mail::assertQueued(MembershipPaymentReceivedMail::class, fn (MembershipPaymentReceivedMail $mail): bool => $mail->hasTo($member->email) && ! $mail->renewal && $mail->price === 29);
});

test('a renewal emails a receipt', function () {
    fakeMembershipMailSquare();
    [$member] = payingMember(['current_period_end' => now()->subHour(), 'next_billing_at' => now()->subHour()]);

    $this->artisan('memberships:bill')->assertSuccessful();

    Mail::assertQueued(MembershipPaymentReceivedMail::class, fn (MembershipPaymentReceivedMail $mail): bool => $mail->hasTo($member->email) && $mail->renewal);
    Mail::assertNotQueued(MembershipPaymentFailedMail::class);
});

test('a failed renewal emails the member and the admins once', function () {
    fakeMembershipMailSquare(declined: true);
    [$member, $membership] = payingMember(['current_period_end' => now()->subHour(), 'next_billing_at' => now()->subHour()]);

    $this->artisan('memberships:bill')->assertSuccessful();
    $this->artisan('memberships:bill')->assertSuccessful();

    expect($membership->refresh()->status)->toBe(OperatorMembership::STATUS_PAST_DUE);
    Mail::assertQueued(MembershipPaymentFailedMail::class, 1);
    Mail::assertQueued(MembershipPaymentFailedMail::class, fn (MembershipPaymentFailedMail $mail): bool => $mail->hasTo($member->email));
    Mail::assertQueued(AdminMembershipPaymentFailedMail::class, fn (AdminMembershipPaymentFailedMail $mail): bool => $mail->hasTo('admin@example.com') && $mail->reason === 'Card declined.');
    Mail::assertNotQueued(MembershipPaymentReceivedMail::class);
});

test('auto-renew emails only when it really changes', function () {
    [$member] = payingMember();

    $this->actingAs($member)->put(route('subscription.auto-renew'), ['auto_renew' => true]);
    Mail::assertNotQueued(MembershipAutoRenewChangedMail::class);

    $this->actingAs($member)->put(route('subscription.auto-renew'), ['auto_renew' => false]);
    $this->actingAs($member)->put(route('subscription.auto-renew'), ['auto_renew' => false]);

    Mail::assertQueued(MembershipAutoRenewChangedMail::class, 1);
});

test('the end of a membership is emailed once', function () {
    fakeMembershipMailSquare();
    [$member] = payingMember(['auto_renew' => false, 'current_period_end' => now()->subHour()]);

    $this->artisan('memberships:bill');
    $this->artisan('memberships:bill');

    Mail::assertQueued(MembershipEndedMail::class, 1);
    Mail::assertQueued(MembershipEndedMail::class, fn (MembershipEndedMail $mail): bool => $mail->hasTo($member->email));
});

test('a new default price emails every member without a custom price when the admin asks', function () {
    [$paying] = payingMember(['current_period_end' => now()->addDays(10), 'next_billing_at' => now()->addDays(10)]);
    $other = makeOperator();
    $custom = makeOperator();
    app(MembershipPricingService::class)->set($custom->email, 5);

    $this->actingAs($this->admin)
        ->put(route('admin.membership-settings.update'), ['mode' => 'paid', 'monthly_price' => 39, 'notify_members' => true])
        ->assertSessionHasNoErrors();

    Mail::assertQueued(MembershipPriceChangedMail::class, 2);
    Mail::assertQueued(MembershipPriceChangedMail::class, fn (MembershipPriceChangedMail $mail): bool => $mail->hasTo($paying->email) && $mail->price === 39 && $mail->appliesFrom !== null);
    Mail::assertQueued(MembershipPriceChangedMail::class, fn (MembershipPriceChangedMail $mail): bool => $mail->hasTo($other->email) && $mail->appliesFrom === null);
});

test('no price email goes out without the checkbox or without a real change', function (array $payload) {
    makeOperator();

    $this->actingAs($this->admin)
        ->put(route('admin.membership-settings.update'), $payload + ['mode' => 'paid', 'monthly_price' => 29])
        ->assertSessionHasNoErrors();

    Mail::assertNotQueued(MembershipPriceChangedMail::class);
})->with([
    'checkbox off' => [['monthly_price' => 39, 'notify_members' => false]],
    'checkbox missing' => [['monthly_price' => 39]],
    'nothing changed' => [['notify_members' => true]],
]);

test('switching to free only tells the members who were being charged', function () {
    [$paying] = payingMember();
    makeOperator();

    $this->actingAs($this->admin)
        ->put(route('admin.membership-settings.update'), ['mode' => 'free', 'monthly_price' => 29, 'notify_members' => true]);

    Mail::assertQueued(MembershipPriceChangedMail::class, 1);
    Mail::assertQueued(MembershipPriceChangedMail::class, fn (MembershipPriceChangedMail $mail): bool => $mail->hasTo($paying->email) && $mail->free);
});

test('removing a custom price tells the member the new price', function () {
    $member = makeOperator();
    $row = app(MembershipPricingService::class)->set($member->email, 5);

    $this->actingAs($this->admin)->delete(route('admin.membership-settings.custom-prices.destroy', $row));

    Mail::assertQueued(MembershipCustomPriceRemovedMail::class, fn (MembershipCustomPriceRemovedMail $mail): bool => $mail->hasTo($member->email) && $mail->price === 29);
});
