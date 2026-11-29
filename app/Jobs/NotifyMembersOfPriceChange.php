<?php

namespace App\Jobs;

use App\Enums\RoleEnum;
use App\Mail\Notices\MembershipPriceChangedMail;
use App\Models\MembershipCustomPrice;
use App\Models\MembershipSetting;
use App\Models\OperatorMembership;
use App\Models\User;
use App\Services\MembershipNotifier;
use App\Services\NotificationMailer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

/**
 * Emails the members who are affected by a change to the default membership price or mode.
 * Members with their own custom price are never affected.
 */
class NotifyMembersOfPriceChange implements ShouldQueue
{
    use Queueable;

    /** Not retried: a second run would email the same members again. */
    public int $tries = 1;

    public function __construct(
        public string $oldMode,
        public int $oldPrice,
        public string $newMode,
        public int $newPrice,
    ) {
        $this->afterCommit = true;
    }

    public function handle(NotificationMailer $mailer, MembershipNotifier $memberships): void
    {
        $modeChanged = $this->oldMode !== $this->newMode;
        $priceChanged = $this->oldPrice !== $this->newPrice;

        if (! $modeChanged && ! $priceChanged) {
            return;
        }

        $customRows = MembershipCustomPrice::query()->get(['user_id', 'email']);
        $customUserIds = $customRows->pluck('user_id')->filter()->flip();
        $customEmails = $customRows->map(fn (MembershipCustomPrice $row): string => Str::lower($row->email))->flip();

        User::query()
            ->whereHas('roles', fn ($roles) => $roles->where('name', RoleEnum::USER->value))
            ->with('membership')
            ->chunkById(200, function ($members) use ($mailer, $memberships, $customUserIds, $customEmails, $modeChanged, $priceChanged): void {
                foreach ($members as $member) {
                    if ($customUserIds->has($member->id) || $customEmails->has(Str::lower($member->email))) {
                        continue;
                    }

                    $mail = $this->mailFor($member->membership, $memberships, $modeChanged, $priceChanged);

                    if ($mail !== null) {
                        $mailer->toUser($member->email, $mail);
                    }
                }
            });
    }

    private function mailFor(
        ?OperatorMembership $membership,
        MembershipNotifier $memberships,
        bool $modeChanged,
        bool $priceChanged,
    ): ?MembershipPriceChangedMail {
        // Moved to the default price when a custom price was removed: billed in any mode.
        $paysDefaultPrice = (bool) $membership?->pays_default_price;

        $newPrice = fn (): MembershipPriceChangedMail => new MembershipPriceChangedMail(
            free: false,
            price: $this->newPrice,
            appliesFrom: $memberships->nextRenewalDate($membership),
        );

        if ($paysDefaultPrice) {
            return $priceChanged ? $newPrice() : null;
        }

        if ($this->newMode === MembershipSetting::MODE_PAID) {
            return $newPrice();
        }

        // Now free: only members who were being charged need to know.
        $wasBeingCharged = $modeChanged
            && $membership !== null
            && $membership->status === OperatorMembership::STATUS_ACTIVE
            && $membership->auto_renew;

        return $wasBeingCharged
            ? new MembershipPriceChangedMail(free: true, price: $this->newPrice, appliesFrom: null)
            : null;
    }
}
