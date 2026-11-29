<?php

namespace App\Services;

use App\Mail\Notices\NewLeadNearbyMail;
use App\Models\CoffeeServiceRequest;
use App\Models\VendingRequest;

/**
 * Emails nearby members once about a lead that has just gone on sale.
 */
class NearbyOperatorEmailNotifier
{
    public function __construct(
        private NearbyOperatorLocator $locator,
        private TwilioSettingsService $alertSettings,
        private LeadService $leads,
        private NotificationMailer $mailer,
    ) {}

    /**
     * @param  string  $leadType  `vending` or `coffee`
     * @return int How many members were emailed.
     */
    public function notify(string $leadType, int $leadId): int
    {
        $model = match ($leadType) {
            LeadService::SOURCE_VENDING => VendingRequest::class,
            LeadService::SOURCE_COFFEE => CoffeeServiceRequest::class,
            default => null,
        };

        $lead = $model === null ? null : $model::query()->find($leadId);

        if ($lead === null || $lead->latitude === null || $lead->longitude === null) {
            return 0;
        }

        $listingUrl = $this->leads->availableListingUrl($leadType, $leadId);

        if ($listingUrl === null) {
            return 0;
        }

        // Claim the lead first, so a retried or repeated job never emails anyone twice.
        $claimed = $model::query()
            ->whereKey($leadId)
            ->whereNull('operator_email_notified_at')
            ->update(['operator_email_notified_at' => now()]);

        if ($claimed === 0) {
            return 0;
        }

        $operators = $this->locator->emailRecipientsWithin(
            (float) $lead->latitude,
            (float) $lead->longitude,
            // The same radius as the text message alerts.
            $this->alertSettings->leadRadiusMiles(),
        );

        foreach ($operators as $operator) {
            $this->mailer->toUser($operator->user?->email, new NewLeadNearbyMail(
                leadType: $leadType === LeadService::SOURCE_COFFEE ? 'office coffee' : 'vending',
                place: implode(', ', array_filter([$lead->city, $lead->state])),
                price: (int) $lead->price,
                leadUrl: $listingUrl,
            ));
        }

        return $operators->count();
    }
}
