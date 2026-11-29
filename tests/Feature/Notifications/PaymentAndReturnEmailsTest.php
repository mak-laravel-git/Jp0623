<?php

use App\Enums\LeadRefundStatus;
use App\Enums\RoleEnum;
use App\Mail\LeadRefundedMail;
use App\Mail\Notices\AdminCardRefundFailedMail;
use App\Mail\Notices\AdminLeadSoldMail;
use App\Mail\Notices\CardRefundCompletedMail;
use App\Mail\Notices\LeadPaymentFailedMail;
use App\Mail\Notices\LeadReturnReceivedMail;
use App\Mail\Notices\LeadReturnRejectedMail;
use App\Mail\Notices\RouteInquiryConfirmationMail;
use App\Models\LeadIssueReport;
use App\Models\LeadPurchase;
use App\Models\LeadRefund;
use App\Models\PaymentEvent;
use App\Models\RouteListing;
use App\Models\User;
use App\Models\VendingRequest;
use App\Services\LeadPurchaseService;
use App\Services\Payments\SquareWebhookHandler;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    $this->admin = User::factory()->create();
    $this->admin->assignRole(RoleEnum::SUPER_ADMIN->value);
});

function pendingLeadPurchase(array $attributes = []): LeadPurchase
{
    $lead = VendingRequest::factory()->create();

    return LeadPurchase::factory()->pending()->create($attributes + [
        'user_id' => makeOperator()->id,
        'leadable_type' => 'vending',
        'leadable_id' => $lead->id,
    ]);
}

/**
 * An open return request for a lead paid fully by card.
 */
function openCardReturn(): LeadIssueReport
{
    $purchase = LeadPurchase::factory()->create([
        'user_id' => makeOperator()->id,
        'price' => 100,
        'amount_cents' => 10000,
        'square_payment_id' => 'PAY-CARD-RETURN',
    ]);

    return LeadIssueReport::factory()->create([
        'lead_purchase_id' => $purchase->id,
        'user_id' => $purchase->user_id,
        'price' => 100,
        'lead_reference' => 'V-'.$purchase->leadable_id,
    ]);
}

test('a sale is reported to the admins', function () {
    $purchase = pendingLeadPurchase();

    app(LeadPurchaseService::class)->applySquarePayment($purchase, squarePaymentObject($purchase));

    Mail::assertQueued(AdminLeadSoldMail::class, fn (AdminLeadSoldMail $mail): bool => $mail->hasTo('admin@example.com') && $mail->reference === "V-{$purchase->leadable_id}");
});

test('a payment that fails later is emailed to the member once', function () {
    $purchase = pendingLeadPurchase();
    $service = app(LeadPurchaseService::class);
    $failed = squarePaymentObject($purchase, ['status' => 'FAILED']);

    $service->applySquarePayment($purchase, $failed, emailFailure: true);
    $service->applySquarePayment($purchase->refresh(), $failed, emailFailure: true);

    Mail::assertQueued(LeadPaymentFailedMail::class, 1);
    Mail::assertQueued(LeadPaymentFailedMail::class, fn (LeadPaymentFailedMail $mail): bool => $mail->hasTo($purchase->user->email));
});

test('a decline the member sees on screen is not emailed', function () {
    $purchase = pendingLeadPurchase();

    app(LeadPurchaseService::class)->applySquarePayment($purchase, squarePaymentObject($purchase, ['status' => 'FAILED']));

    Mail::assertNotQueued(LeadPaymentFailedMail::class);
});

test('the Square webhook emails the member about a failed payment', function () {
    $purchase = pendingLeadPurchase();

    $event = PaymentEvent::query()->forceCreate([
        'provider' => 'square',
        'event_id' => 'evt-failed',
        'type' => 'payment.updated',
        'payload' => ['data' => ['object' => ['payment' => squarePaymentObject($purchase, ['status' => 'FAILED'])]]],
    ]);

    app(SquareWebhookHandler::class)->handle($event);

    Mail::assertQueued(LeadPaymentFailedMail::class, 1);
});

test('a failed card refund tells the admins once and the member only what is true', function () {
    fakeSquareHttp(['connect.squareupsandbox.com/v2/refunds' => Http::response(['errors' => [['category' => 'REFUND_ERROR', 'code' => 'REFUND_DECLINED', 'detail' => 'Window passed']]], 400)]);
    $report = openCardReturn();

    $this->actingAs($this->admin)->post(route('admin.lead-issues.refund', $report), ['type' => 'dollar', 'lead_action' => 'resell', 'admin_note' => 'Checked.'])->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post(route('admin.refunds.retry', LeadRefund::query()->sole()));

    Mail::assertQueued(AdminCardRefundFailedMail::class, 1);
    Mail::assertNotQueued(CardRefundCompletedMail::class);

    $mail = Mail::queued(LeadRefundedMail::class)->sole();
    $html = $mail->render();

    expect($html)->toContain('not sent yet')->not->toContain('Back to your card')
        ->and($mail->envelope()->subject)->toContain('approved for a refund');
});

test('when a failed card refund later succeeds the member is told', function () {
    Http::fake([
        '*__inertia_ssr*' => Http::response('', 404),
        'connect.squareupsandbox.com/v2/refunds' => Http::sequence()
            ->push(['errors' => [['category' => 'REFUND_ERROR', 'code' => 'REFUND_DECLINED', 'detail' => 'Window passed']]], 400)
            ->push(['refund' => ['id' => 'REF2', 'status' => 'COMPLETED']]),
    ]);
    $report = openCardReturn();

    $this->actingAs($this->admin)->post(route('admin.lead-issues.refund', $report), ['type' => 'dollar', 'lead_action' => 'resell', 'admin_note' => 'Checked.']);
    $refund = LeadRefund::query()->sole();
    $this->actingAs($this->admin)->post(route('admin.refunds.retry', $refund));

    expect($refund->refresh()->status)->toBe(LeadRefundStatus::COMPLETED)
        ->and($refund->failure_notified_at)->toBeNull();
    Mail::assertQueued(CardRefundCompletedMail::class, fn (CardRefundCompletedMail $mail): bool => $mail->hasTo($report->user->email));
});

test('a card refund that works needs no extra email', function () {
    fakeSquareHttp(['connect.squareupsandbox.com/v2/refunds' => Http::response(['refund' => ['id' => 'REF1', 'status' => 'COMPLETED']])]);
    $report = openCardReturn();

    $this->actingAs($this->admin)->post(route('admin.lead-issues.refund', $report), ['type' => 'dollar', 'lead_action' => 'resell', 'admin_note' => 'Checked.']);

    Mail::assertQueued(LeadRefundedMail::class, 1);
    Mail::assertNotQueued(CardRefundCompletedMail::class);
    Mail::assertNotQueued(AdminCardRefundFailedMail::class);
    expect(Mail::queued(LeadRefundedMail::class)->sole()->render())->toContain('Back to your card');
});

test('sending a lead back confirms it to the member', function () {
    $member = makeOperator();
    $purchase = LeadPurchase::factory()->create(['user_id' => $member->id]);

    $this->actingAs($member)
        ->post(route('leads.purchases.issue.store', $purchase), ['category' => 'fake_lead', 'reason' => 'The phone number is wrong and nobody asked for vending.'])
        ->assertSessionHasNoErrors();

    Mail::assertQueued(LeadReturnReceivedMail::class, fn (LeadReturnReceivedMail $mail): bool => $mail->hasTo($member->email));
});

test('rejecting a return emails the member the reason', function () {
    $report = openCardReturn();

    $this->actingAs($this->admin)
        ->put(route('admin.lead-issues.update', $report), ['status' => 'rejected', 'admin_note' => 'We spoke with the location.'])
        ->assertSessionHasNoErrors();

    Mail::assertQueued(LeadReturnRejectedMail::class, fn (LeadReturnRejectedMail $mail): bool => $mail->hasTo($report->user->email) && $mail->note === 'We spoke with the location.');
});

test('a route inquiry is confirmed to the account email, not the typed one', function () {
    $member = makeOperator();
    $listing = RouteListing::factory()->create();

    $this->actingAs($member)->post(route('routes.inquiries.store', $listing), [
        'contact_name' => 'Alex Jordan',
        'contact_email' => 'somebody-else@example.test',
        'message' => 'I am interested in this route. Please send more details.',
    ])->assertSessionHasNoErrors();

    Mail::assertQueued(RouteInquiryConfirmationMail::class, fn (RouteInquiryConfirmationMail $mail): bool => $mail->hasTo($member->email) && ! $mail->hasTo('somebody-else@example.test'));
});
