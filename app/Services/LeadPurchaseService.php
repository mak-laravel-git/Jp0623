<?php

namespace App\Services;

use App\Enums\CreditTransactionType;
use App\Exceptions\Payments\LeadUnavailableException;
use App\Exceptions\Payments\PaymentFailedException;
use App\Exceptions\Payments\SquareNotConfiguredException;
use App\Exceptions\Payments\SquarePaymentException;
use App\Mail\LeadPurchasedBuyerMail;
use App\Mail\LeadPurchasedContactMail;
use App\Mail\Notices\AdminLeadSoldMail;
use App\Mail\Notices\LeadPaymentFailedMail;
use App\Models\LeadPurchase;
use App\Models\User;
use App\Services\Payments\SquareClient;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Sells a lead to exactly one operator and charges them through Square.
 *
 * Order of operations (see SQUARE_PAYMENT_PLAN.md):
 *  1. reserve the lead (unique `lead_lock`) so two operators can never both pay,
 *  2. charge outside any DB transaction using a stable idempotency key,
 *  3. finalise the purchase from Square's answer (paid, failed, or still pending).
 *
 * Every state transition is idempotent and only acts on `pending` rows, so the
 * controller, the webhook and the reconcile command can finish a purchase in any
 * order.
 */
class LeadPurchaseService
{
    public function __construct(
        private SquareClient $square,
        private LeadService $leads,
        private CreditService $credits,
        private NotificationMailer $mailer,
    ) {}

    /**
     * Reserve the lead, charge the card and unlock the lead when Square confirms.
     *
     * Returns a `paid` purchase, or a `pending` one when the outcome is not known
     * yet (the webhook or `payments:reconcile` settles it).
     *
     * @throws SquareNotConfiguredException
     * @throws LeadUnavailableException
     * @throws PaymentFailedException
     */
    public function checkout(User $user, string $source, int $leadId, ?string $sourceToken, bool $useCredits = false): LeadPurchase
    {
        $own = $user->leadPurchases()
            ->where('leadable_type', $source)
            ->where('leadable_id', $leadId)
            ->whereIn('status', [LeadPurchase::STATUS_PAID, LeadPurchase::STATUS_PENDING])
            ->first();

        if ($own !== null) {
            return $own;
        }

        $purchase = $this->reserve($user, $source, $leadId, $useCredits);

        if ($purchase->amount_cents === 0) {
            return $this->completeWithCredits($purchase);
        }

        if ($sourceToken === null || $sourceToken === '') {
            $this->markFailed($purchase, 'NO_CARD', 'VALIDATION');

            throw PaymentFailedException::fromCode('NO_CARD');
        }

        try {
            $payment = $this->square->createPayment($this->paymentPayload($purchase, $user, $source, $sourceToken));
        } catch (SquarePaymentException $exception) {
            return $this->handleChargeException($purchase, $exception);
        }

        return $this->applySquarePayment($purchase, $payment);
    }

    /**
     * Apply a Square payment object to a purchase (webhook, reconcile, checkout).
     *
     * Idempotent: only `pending` purchases change. `COMPLETED` unlocks the lead
     * after amount, currency and location are re-validated; `FAILED` / `CANCELED`
     * releases it; anything else just records the Square ids.
     *
     * @param  array<string, mixed>  $payment
     * @param  bool  $emailFailure  Email the member if this settles the purchase as failed. For the webhook
     *                              and the reconcile command, where the member is not watching the screen.
     */
    public function applySquarePayment(LeadPurchase $purchase, array $payment, bool $emailFailure = false): LeadPurchase
    {
        return DB::transaction(function () use ($purchase, $payment, $emailFailure): LeadPurchase {
            $locked = LeadPurchase::query()->lockForUpdate()->findOrFail($purchase->id);

            if (! $locked->isPending()) {
                return $locked;
            }

            $status = (string) ($payment['status'] ?? '');

            if ($status === 'COMPLETED') {
                return $this->completeIfValid($locked, $payment);
            }

            if (in_array($status, ['FAILED', 'CANCELED'], true)) {
                $failed = $this->failLocked($locked, 'PAYMENT_'.$status, 'PAYMENT_STATUS', null, $status);

                if ($emailFailure) {
                    $this->emailPaymentFailed($failed);
                }

                return $failed;
            }

            $locked->forceFill([
                'square_payment_id' => $payment['id'] ?? $locked->square_payment_id,
                'square_status' => $status !== '' ? $status : $locked->square_status,
            ])->save();

            return $locked;
        });
    }

    /**
     * Release a pending purchase after a definitive failure.
     */
    public function markFailed(
        LeadPurchase $purchase,
        ?string $code,
        ?string $category = null,
        ?string $detail = null,
        bool $emailFailure = false,
    ): LeadPurchase {
        return DB::transaction(function () use ($purchase, $code, $category, $detail, $emailFailure): LeadPurchase {
            $locked = LeadPurchase::query()->lockForUpdate()->findOrFail($purchase->id);

            if (! $locked->isPending()) {
                return $locked;
            }

            $failed = $this->failLocked($locked, $code, $category, $detail);

            if ($emailFailure) {
                $this->emailPaymentFailed($failed);
            }

            return $failed;
        });
    }

    /**
     * Whether Square's payment matches what we asked to charge.
     *
     * @param  array<string, mixed>  $payment
     */
    public function paymentMatchesPurchase(LeadPurchase $purchase, array $payment): bool
    {
        $money = $payment['amount_money'] ?? [];
        $locationId = $payment['location_id'] ?? null;

        return (int) ($money['amount'] ?? -1) === $purchase->amount_cents
            && strtoupper((string) ($money['currency'] ?? '')) === strtoupper($purchase->currency)
            && ($locationId === null || $locationId === $this->square->locationId());
    }

    /**
     * @throws LeadUnavailableException
     */
    private function reserve(User $user, string $source, int $leadId, bool $useCredits): LeadPurchase
    {
        $leadKey = LeadPurchase::leadKey($source, $leadId);

        try {
            return DB::transaction(function () use ($user, $source, $leadId, $leadKey, $useCredits): LeadPurchase {
                $lead = $this->leads->modelClass($source)::query()
                    ->whereIn('status', LeadService::LISTED_STATUSES)
                    ->lockForUpdate()
                    ->findOrFail($leadId);

                if ($lead->price === null || (int) $lead->price < 1) {
                    throw new LeadUnavailableException(
                        'This lead is not available for purchase until a price is set.',
                    );
                }

                $price = max(1, (int) $lead->price);

                if (LeadPurchase::query()->where('lead_lock', $leadKey)->exists()) {
                    throw new LeadUnavailableException;
                }

                // Lock the member row so the Credits read here are the ones spent below.
                User::query()->lockForUpdate()->findOrFail($user->id);

                $credits = $useCredits ? $this->credits->usableFor($user, $price) : 0;
                $cardCents = ($price - $credits) * 100;

                if ($cardCents > 0) {
                    $this->square->assertConfigured();
                }

                $purchase = $user->leadPurchases()->create([
                    'leadable_type' => $source,
                    'leadable_id' => $leadId,
                    'price' => $price,
                    'credits_applied' => $credits,
                    'status' => LeadPurchase::STATUS_PENDING,
                    'lead_lock' => $leadKey,
                    'amount_cents' => $cardCents,
                    'currency' => $this->square->currency(),
                    'payment_provider' => $cardCents === 0 ? LeadPurchase::PROVIDER_CREDITS : LeadPurchase::PROVIDER_SQUARE,
                    'idempotency_key' => (string) Str::uuid(),
                ]);

                if ($credits > 0) {
                    $this->credits->spend($user, $credits, $purchase, 'Used for lead '.LeadService::publicIdFor($source, $leadId));
                }

                return $purchase;
            });
        } catch (UniqueConstraintViolationException) {
            throw new LeadUnavailableException;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentPayload(LeadPurchase $purchase, User $user, string $source, string $sourceToken): array
    {
        return [
            'idempotency_key' => $purchase->idempotency_key,
            'source_id' => $sourceToken,
            'location_id' => $this->square->locationId(),
            'amount_money' => [
                'amount' => $purchase->amount_cents,
                'currency' => $purchase->currency,
            ],
            'reference_id' => 'LP-'.$purchase->id,
            'note' => 'Lead '.LeadService::publicIdFor($source, $purchase->leadable_id)." / user #{$user->id}",
            'buyer_email_address' => $user->email,
            'autocomplete' => true,
        ];
    }

    /**
     * @throws PaymentFailedException
     */
    private function handleChargeException(LeadPurchase $purchase, SquarePaymentException $exception): LeadPurchase
    {
        if ($exception->isOutcomeUnknown()) {
            Log::warning('square.payment.unknown_outcome', [
                'purchase_id' => $purchase->id,
                'user_id' => $purchase->user_id,
                'code' => $exception->errorCode,
                'category' => $exception->category,
                'http_status' => $exception->httpStatus,
            ]);

            return $purchase->refresh();
        }

        $this->markFailed($purchase, $exception->errorCode, $exception->category, $exception->detail);

        if ($exception->isConfigurationProblem()) {
            Log::error('square.payment.configuration_problem', [
                'purchase_id' => $purchase->id,
                'code' => $exception->errorCode,
                'category' => $exception->category,
            ]);
        }

        throw PaymentFailedException::fromSquare($exception);
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function completeIfValid(LeadPurchase $locked, array $payment): LeadPurchase
    {
        if (! $this->paymentMatchesPurchase($locked, $payment)) {
            Log::critical('square.payment.mismatch', [
                'purchase_id' => $locked->id,
                'square_payment_id' => $payment['id'] ?? null,
                'expected_cents' => $locked->amount_cents,
                'square_amount' => $payment['amount_money']['amount'] ?? null,
            ]);

            $locked->forceFill([
                'square_payment_id' => $payment['id'] ?? $locked->square_payment_id,
                'square_status' => 'COMPLETED',
                'square_payload' => $this->sanitizePayload($payment),
            ])->save();

            return $locked;
        }

        $card = $payment['card_details']['card'] ?? [];

        $locked->forceFill([
            'status' => LeadPurchase::STATUS_PAID,
            'square_payment_id' => $payment['id'] ?? null,
            'square_order_id' => $payment['order_id'] ?? null,
            'square_status' => 'COMPLETED',
            'square_receipt_url' => $payment['receipt_url'] ?? null,
            'square_receipt_number' => $payment['receipt_number'] ?? null,
            'card_brand' => $card['card_brand'] ?? null,
            'card_last4' => $card['last_4'] ?? null,
            'square_payload' => $this->sanitizePayload($payment),
            'failure_code' => null,
            'failure_category' => null,
            'failure_message' => null,
            'paid_at' => now(),
            'purchased_at' => now(),
        ])->save();

        $this->queuePurchaseEmails($locked);

        return $locked;
    }

    /**
     * The Credits covered the whole price: no card charge, the purchase is paid straight away.
     */
    private function completeWithCredits(LeadPurchase $purchase): LeadPurchase
    {
        return DB::transaction(function () use ($purchase): LeadPurchase {
            $locked = LeadPurchase::query()->lockForUpdate()->findOrFail($purchase->id);

            if (! $locked->isPending()) {
                return $locked;
            }

            $locked->forceFill([
                'status' => LeadPurchase::STATUS_PAID,
                'paid_at' => now(),
                'purchased_at' => now(),
            ])->save();

            $this->queuePurchaseEmails($locked);

            return $locked;
        });
    }

    /**
     * Email the operator the lead contact's details and the lead contact the
     * operator's details. Runs once, on the pending → paid transition.
     */
    private function queuePurchaseEmails(LeadPurchase $purchase): void
    {
        $purchase->loadMissing(['user.operatorProfile', 'leadable']);

        $buyerEmail = $purchase->user?->email;
        $contactEmail = $purchase->leadable?->email;

        if ($buyerEmail !== null && $buyerEmail !== '') {
            Mail::to($buyerEmail)->queue(new LeadPurchasedBuyerMail($purchase));
        }

        if ($contactEmail !== null && $contactEmail !== '') {
            Mail::to($contactEmail)->queue(new LeadPurchasedContactMail($purchase));
        }

        $this->mailer->toAdmins(new AdminLeadSoldMail(
            reference: LeadService::publicIdFor($purchase->leadable_type, $purchase->leadable_id),
            buyerName: (string) $purchase->user?->name,
            buyerEmail: (string) $buyerEmail,
            price: (int) $purchase->price,
            credits: (int) $purchase->credits_applied,
        ));
    }

    private function emailPaymentFailed(LeadPurchase $purchase): void
    {
        $this->mailer->toUser($purchase->user?->email, new LeadPaymentFailedMail(
            reference: LeadService::publicIdFor($purchase->leadable_type, $purchase->leadable_id),
            price: (int) $purchase->price,
            creditsRestored: (int) $purchase->credits_applied,
        ));
    }

    private function failLocked(
        LeadPurchase $locked,
        ?string $code,
        ?string $category,
        ?string $detail,
        ?string $squareStatus = null,
    ): LeadPurchase {
        $locked->forceFill([
            'status' => LeadPurchase::STATUS_FAILED,
            'lead_lock' => null,
            'square_status' => $squareStatus ?? $locked->square_status,
            'failure_code' => $code !== null ? Str::limit($code, 100, '') : null,
            'failure_category' => $category !== null ? Str::limit($category, 100, '') : null,
            'failure_message' => $detail !== null ? Str::limit($detail, 500, '') : null,
        ])->save();

        if ($locked->credits_applied > 0) {
            $this->credits->grant(
                $locked->user,
                $locked->credits_applied,
                CreditTransactionType::PURCHASE_RESTORE,
                $locked,
                note: 'Purchase did not go through',
            );
        }

        return $locked;
    }

    /**
     * Keep an audit copy of Square's payment without card identifiers we do not need.
     *
     * @param  array<string, mixed>  $payment
     * @return array<string, mixed>
     */
    private function sanitizePayload(array $payment): array
    {
        unset(
            $payment['card_details']['card']['fingerprint'],
            $payment['card_details']['card']['cardholder_name'],
            $payment['buyer_email_address'],
        );

        return $payment;
    }
}
