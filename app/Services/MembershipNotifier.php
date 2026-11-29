<?php

namespace App\Services;

use App\Mail\Notices\AdminMembershipPaymentFailedMail;
use App\Mail\Notices\MembershipAutoRenewChangedMail;
use App\Mail\Notices\MembershipCustomPriceRemovedMail;
use App\Mail\Notices\MembershipEndedMail;
use App\Mail\Notices\MembershipPaymentFailedMail;
use App\Mail\Notices\MembershipPaymentReceivedMail;
use App\Models\MembershipPayment;
use App\Models\OperatorMembership;

/**
 * Emails about one member's membership.
 */
class MembershipNotifier
{
    public function __construct(private NotificationMailer $mailer) {}

    public function paymentReceived(MembershipPayment $payment, bool $renewal): void
    {
        if (! $payment->isPaid()) {
            return;
        }

        $this->mailer->toUser($payment->user?->email, new MembershipPaymentReceivedMail(
            renewal: $renewal,
            price: (int) $payment->price,
            paidUntil: $payment->membership?->current_period_end?->format('F j, Y'),
            paymentId: $payment->id,
        ));
    }

    public function renewalFailed(OperatorMembership $membership, int $price, ?string $reason): void
    {
        $user = $membership->user;

        if ($user === null) {
            return;
        }

        $this->mailer->toUser($user->email, new MembershipPaymentFailedMail($price));
        $this->mailer->toAdmins(new AdminMembershipPaymentFailedMail(
            member: $user->name,
            memberEmail: $user->email,
            price: $price,
            reason: $reason ?: 'Unknown',
        ));
    }

    public function autoRenewChanged(OperatorMembership $membership): void
    {
        $this->mailer->toUser($membership->user?->email, new MembershipAutoRenewChangedMail(
            autoRenew: (bool) $membership->auto_renew,
            periodEnd: $membership->current_period_end?->format('F j, Y'),
        ));
    }

    public function ended(OperatorMembership $membership): void
    {
        $this->mailer->toUser($membership->user?->email, new MembershipEndedMail);
    }

    public function customPriceRemoved(OperatorMembership $membership, int $defaultPrice): void
    {
        $this->mailer->toUser($membership->user?->email, new MembershipCustomPriceRemovedMail(
            price: $defaultPrice,
            appliesFrom: $this->nextRenewalDate($membership),
        ));
    }

    /**
     * The date a new price takes effect for somebody inside a paid period that will renew, otherwise null.
     */
    public function nextRenewalDate(?OperatorMembership $membership): ?string
    {
        if ($membership === null || ! $membership->hasValidPaidPeriod() || ! $membership->auto_renew) {
            return null;
        }

        return ($membership->next_billing_at ?? $membership->current_period_end)?->format('F j, Y');
    }
}
