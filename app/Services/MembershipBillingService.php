<?php

namespace App\Services;

use App\Exceptions\Payments\SquarePaymentException;
use App\Models\MembershipCustomPrice;
use App\Models\MembershipPayment;
use App\Models\OperatorMembership;
use App\Services\Payments\SquareClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MembershipBillingService
{
    public function __construct(
        private MembershipSettingsService $settings,
        private MembershipPricingService $pricing,
        private SquareClient $square,
        private MembershipNotifier $notifier,
    ) {}

    /**
     * Charge due memberships. Returns [charged, failed, skipped].
     *
     * @return array{charged: int, failed: int, skipped: int}
     */
    public function billDue(): array
    {
        $charged = 0;
        $failed = 0;
        $skipped = 0;

        // While membership is free for everyone, only members with a custom price (or who were moved to the
        // default price when their custom price was removed) are billed.
        $onlyCustomPrices = $this->settings->isFree();

        if ($onlyCustomPrices
            && ! MembershipCustomPrice::query()->exists()
            && ! OperatorMembership::query()->where('pays_default_price', true)->exists()) {
            return compact('charged', 'failed', 'skipped');
        }

        if (! $this->square->isConfigured()) {
            Log::warning('membership.billing.square_not_configured');

            return compact('charged', 'failed', 'skipped');
        }

        $this->endMembershipsWithoutAutoRenew();

        $due = OperatorMembership::query()
            ->where('status', OperatorMembership::STATUS_ACTIVE)
            ->where('auto_renew', true)
            ->whereNotNull('next_billing_at')
            ->where('next_billing_at', '<=', now())
            ->whereNotNull('square_customer_id')
            ->whereNotNull('square_card_id')
            ->orderBy('id')
            ->with('user')
            ->get();

        if ($onlyCustomPrices) {
            $due = $due->filter(
                fn (OperatorMembership $membership): bool => $membership->user !== null
                    && ($membership->pays_default_price
                        || $this->pricing->customPriceFor($membership->user) !== null),
            );
        }

        foreach ($due as $membership) {
            try {
                $payment = $this->chargeMembership($membership);
            } catch (SquarePaymentException $exception) {
                $this->markPastDue($membership, $exception);
                $this->notifyRenewalFailed($membership, $exception->detail ?? $exception->getMessage());
                $failed++;

                continue;
            } catch (\Throwable $exception) {
                Log::error('membership.billing.unexpected', [
                    'membership_id' => $membership->id,
                    'message' => $exception->getMessage(),
                ]);
                $this->markPastDue($membership, null, $exception->getMessage());
                // The technical message stays in the log, not in an email.
                $this->notifyRenewalFailed($membership, 'Unexpected error, see the application log.');
                $failed++;

                continue;
            }

            // Outside the try: a notification problem must never mark a paid membership past due.
            $charged++;
            $this->notifier->paymentReceived($payment, renewal: true);
        }

        return compact('charged', 'failed', 'skipped');
    }

    /**
     * @throws SquarePaymentException
     */
    public function chargeMembership(OperatorMembership $membership): MembershipPayment
    {
        $this->square->assertConfigured();

        $user = $membership->user;
        $price = $user !== null
            ? $this->pricing->priceFor($user)
            : $this->settings->monthlyPrice();

        $payment = MembershipPayment::query()->create([
            'user_id' => $membership->user_id,
            'operator_membership_id' => $membership->id,
            'price' => $price,
            'amount_cents' => $price * 100,
            'currency' => $this->square->currency(),
            'status' => MembershipPayment::STATUS_PENDING,
            'payment_provider' => MembershipPayment::PROVIDER_SQUARE,
            'idempotency_key' => (string) Str::uuid(),
            'card_brand' => $membership->card_brand,
            'card_last4' => $membership->card_last4,
        ]);

        try {
            $squarePayment = $this->square->createPayment([
                'idempotency_key' => $payment->idempotency_key,
                'source_id' => $membership->square_card_id,
                'customer_id' => $membership->square_customer_id,
                'autocomplete' => true,
                'location_id' => $this->square->locationId(),
                'amount_money' => [
                    'amount' => $payment->amount_cents,
                    'currency' => $payment->currency,
                ],
                'reference_id' => 'MB-'.$payment->id,
                'note' => 'Operator membership renewal',
                'buyer_email_address' => $user?->email,
            ]);
        } catch (SquarePaymentException $exception) {
            $payment->forceFill([
                'status' => MembershipPayment::STATUS_FAILED,
                'failure_code' => $exception->errorCode,
                'failure_category' => $exception->category,
                'failure_message' => $exception->detail ?? $exception->getMessage(),
            ])->save();

            throw $exception;
        }

        $status = (string) ($squarePayment['status'] ?? '');

        if ($status !== 'COMPLETED') {
            $payment->forceFill([
                'status' => MembershipPayment::STATUS_FAILED,
                'square_payment_id' => $squarePayment['id'] ?? null,
                'square_status' => $status !== '' ? $status : null,
                'square_payload' => $squarePayment,
                'failure_code' => 'PAYMENT_'.$status,
                'failure_message' => 'Membership renewal was not completed.',
            ])->save();

            throw new SquarePaymentException(
                category: 'PAYMENT_STATUS',
                errorCode: 'PAYMENT_'.$status,
                detail: 'Membership renewal was not completed.',
            );
        }

        return DB::transaction(function () use ($payment, $membership, $squarePayment, $price): MembershipPayment {
            $lockedPayment = MembershipPayment::query()->lockForUpdate()->findOrFail($payment->id);
            $lockedMembership = OperatorMembership::query()->lockForUpdate()->findOrFail($membership->id);

            $card = $squarePayment['card_details']['card'] ?? [];
            $periodStart = $lockedMembership->current_period_end?->copy() ?? now();
            $periodEnd = $periodStart->copy()->addDays(30);

            $lockedPayment->forceFill([
                'status' => MembershipPayment::STATUS_PAID,
                'square_payment_id' => $squarePayment['id'] ?? null,
                'square_order_id' => $squarePayment['order_id'] ?? null,
                'square_status' => 'COMPLETED',
                'square_receipt_url' => $squarePayment['receipt_url'] ?? null,
                'square_receipt_number' => $squarePayment['receipt_number'] ?? null,
                'card_brand' => $card['card_brand'] ?? $lockedPayment->card_brand,
                'card_last4' => $card['last_4'] ?? $lockedPayment->card_last4,
                'square_payload' => $squarePayment,
                'paid_at' => now(),
            ])->save();

            $lockedMembership->forceFill([
                'status' => OperatorMembership::STATUS_ACTIVE,
                'monthly_price' => $price,
                'card_brand' => $lockedPayment->card_brand,
                'card_last4' => $lockedPayment->card_last4,
                'current_period_start' => $periodStart,
                'current_period_end' => $periodEnd,
                'next_billing_at' => $periodEnd,
            ])->save();

            return $lockedPayment->refresh();
        });
    }

    /**
     * Members who switched auto-renew off are never charged again; when their paid period is over the
     * membership is marked canceled.
     */
    private function endMembershipsWithoutAutoRenew(): void
    {
        $over = fn () => OperatorMembership::query()
            ->where('status', OperatorMembership::STATUS_ACTIVE)
            ->where('auto_renew', false)
            ->where('current_period_end', '<=', now());

        foreach ($over()->with('user')->get() as $membership) {
            $canceled = $over()->whereKey($membership->id)->update([
                'status' => OperatorMembership::STATUS_CANCELED,
                'canceled_at' => now(),
            ]);

            if ($canceled === 1) {
                $this->notifier->ended($membership);
            }
        }
    }

    private function notifyRenewalFailed(OperatorMembership $membership, string $reason): void
    {
        $price = $membership->user !== null
            ? $this->pricing->priceFor($membership->user)
            : $this->settings->monthlyPrice();

        $this->notifier->renewalFailed($membership, $price, $reason);
    }

    private function markPastDue(
        OperatorMembership $membership,
        ?SquarePaymentException $exception = null,
        ?string $fallbackMessage = null,
    ): void {
        $membership->forceFill([
            'status' => OperatorMembership::STATUS_PAST_DUE,
        ])->save();

        Log::warning('membership.billing.past_due', [
            'membership_id' => $membership->id,
            'user_id' => $membership->user_id,
            'code' => $exception?->errorCode,
            'message' => $exception?->detail ?? $fallbackMessage,
        ]);
    }
}
