<?php

namespace App\Demo;

use App\Models\OperatorMembership;
use App\Models\User;
use App\Services\LeadService;
use App\Services\MembershipPricingService;
use App\Services\MembershipService;

class OperatorDashboardData
{
    /**
     * @return array<string, mixed>
     */
    public static function for(User $user): array
    {
        $profile = $user->operatorProfile;
        $firstName = $profile?->first_name
            ?: str($user->name)->before(' ')->toString()
            ?: $user->name;

        $leadService = app(LeadService::class);
        $leads = $leadService->availableFor($user);
        $counts = $leadService->counts($user);

        $pricing = app(MembershipPricingService::class);
        $membership = app(MembershipService::class)->ensureFor($user);
        $requiresPayment = $pricing->requiresPayment($user);
        $monthlyPrice = $pricing->priceFor($user);
        $membershipLabel = match ($membership->status) {
            OperatorMembership::STATUS_ACTIVE => '$'.(int) ($membership->monthly_price ?: $monthlyPrice).'/mo',
            OperatorMembership::STATUS_REQUIRED => 'Required',
            OperatorMembership::STATUS_PAST_DUE => 'Past due',
            OperatorMembership::STATUS_CANCELED => 'Canceled',
            default => 'Free',
        };

        $renewalDate = ($membership->next_billing_at ?? $membership->current_period_end)?->format('M j');
        $hasPaidPeriod = $membership->hasValidPaidPeriod();
        $paidPrice = $hasPaidPeriod ? (int) $membership->monthly_price : null;
        $nextPayment = $hasPaidPeriod && $membership->auto_renew && $renewalDate !== null
            ? ['amount' => $monthlyPrice, 'date' => $renewalDate]
            : null;
        $endsOn = $hasPaidPeriod && ! $membership->auto_renew
            ? $membership->current_period_end?->format('M j')
            : null;

        $membershipHint = match (true) {
            $requiresPayment && $membership->needsPayment() => 'Subscribe to buy leads',
            $nextPayment !== null && $paidPrice !== null && $paidPrice !== $nextPayment['amount'] => "Next payment \${$nextPayment['amount']} on {$nextPayment['date']} (new price)",
            $nextPayment !== null => "Next payment \${$nextPayment['amount']} on {$nextPayment['date']}",
            $endsOn !== null => "Ends {$endsOn}, no more charges",
            default => null,
        };

        $activity = array_map(
            fn (array $lead): array => [
                'text' => "New lead listed: {$lead['type']}".($lead['city'] !== '' ? " in {$lead['city']}" : ''),
                'when' => $lead['listed'],
            ],
            array_slice($leads, 0, 3),
        );

        return [
            'firstName' => $firstName,
            'primaryCity' => $profile?->primary_city ?: 'Not set',
            'subscription' => [
                'status' => $membership->status,
                'label' => $membershipLabel,
                'needs_payment' => $requiresPayment && $membership->needsPayment(),
                'is_paid_mode' => $requiresPayment,
                'monthly_price' => $monthlyPrice,
                'auto_renew' => $membership->auto_renew,
                'next_payment' => $nextPayment,
                'ends_on' => $endsOn,
            ],
            'kpis' => [
                [
                    'label' => 'Available leads',
                    'value' => (string) $counts['available'],
                    'hint' => null,
                ],
                [
                    'label' => 'Purchased leads',
                    'value' => (string) $counts['purchased'],
                    'hint' => null,
                ],
                [
                    'label' => 'Membership',
                    'value' => $membershipLabel,
                    'hint' => $membershipHint,
                ],
            ],
            'leads' => $leads,
            'newestLeads' => array_slice($leads, 0, 4),
            'activity' => $activity,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function subscription(): array
    {
        return [
            'planPrice' => 'Free',
            'status' => 'free',
            'includes' => [
                'All verified leads in your area',
                'SMS and email alerts',
                'Lead issue support',
                'Proposal builder',
            ],
        ];
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    public static function faq(): array
    {
        return [
            [
                'question' => 'What is a qualified location lead?',
                'answer' => 'A location that asked for vending, spoke with our team and passed verification. You get the details they gave us plus private notes.',
            ],
            [
                'question' => 'What am I purchasing?',
                'answer' => "The location's contact information and the chance to win their business. It is not a guaranteed contract, placement or sale.",
            ],
            [
                'question' => 'What happens after I buy a lead?',
                'answer' => 'The contact details and notes unlock right away. We tell the location an operator will reach out.',
            ],
            [
                'question' => 'Can I get a refund?',
                'answer' => 'Report an issue within 7 days from Purchased location leads. We verify it and may issue a credit or refund.',
            ],
            [
                'question' => 'How do I change my lead area?',
                'answer' => 'Update your primary city in Location settings. You can change it 5 times every 90 days.',
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function routes(): array
    {
        return [
            [
                'id' => 'R-58',
                'city' => 'Dallas–Fort Worth, TX',
                'about' => 'Office & light industrial',
                'locs' => 14,
                'machines' => 22,
                'rev' => 168000,
                'ask' => 210000,
                'fin' => 'Yes',
                'listed' => 'Oct 25',
            ],
            [
                'id' => 'R-55',
                'city' => 'Charlotte, NC',
                'about' => 'Healthcare combo route',
                'locs' => 9,
                'machines' => 13,
                'rev' => 96500,
                'ask' => 118000,
                'fin' => 'No',
                'listed' => 'Oct 19',
            ],
            [
                'id' => 'R-52',
                'city' => 'Orlando, FL',
                'about' => 'Apartment AI coolers',
                'locs' => 6,
                'machines' => 6,
                'rev' => 54000,
                'ask' => 72000,
                'fin' => 'Yes',
                'listed' => 'Oct 11',
            ],
            [
                'id' => 'R-49',
                'city' => 'Indianapolis, IN',
                'about' => 'School & gym snack route',
                'locs' => 11,
                'machines' => 17,
                'rev' => 81200,
                'ask' => 95000,
                'fin' => 'Yes',
                'listed' => 'Oct 03',
            ],
            [
                'id' => 'R-44',
                'city' => 'Phoenix, AZ',
                'about' => 'Warehouse drink route',
                'locs' => 8,
                'machines' => 12,
                'rev' => 72500,
                'ask' => 84000,
                'fin' => 'No',
                'listed' => 'Sep 21',
            ],
        ];
    }

    /**
     * What the member has really saved; anything missing stays empty.
     *
     * @return array{firstName: string, lastName: string, company: string, email: string, phone: string, hasProfile: bool, leadAlerts: bool}
     */
    public static function account(User $user): array
    {
        $profile = $user->operatorProfile;
        $name = trim($user->name);

        return [
            'firstName' => (string) ($profile?->first_name ?: str($name)->before(' ')),
            'lastName' => (string) ($profile?->last_name ?: (str_contains($name, ' ') ? str($name)->after(' ') : '')),
            'company' => (string) $profile?->company_name,
            'email' => $user->email,
            'phone' => (string) $profile?->phone,
            'hasProfile' => $profile !== null,
            // A profile created a moment ago has not read the column default back yet.
            'leadAlerts' => (bool) ($profile?->email_lead_alerts ?? true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function billing(): array
    {
        return [
            'paymentMethod' => [
                'brand' => 'Visa',
                'last4' => '0000',
                'expires' => '08/28',
            ],
            'invoices' => [
                [
                    'id' => 'INV-1042',
                    'location' => 'Gulf Freight Co.',
                    'date' => 'Oct 28',
                    'status' => 'Paid',
                    'description' => 'Location lead',
                    'amount' => 185.0,
                    'qty' => 1,
                ],
                [
                    'id' => 'INV-1036',
                    'location' => 'Peach Bank',
                    'date' => 'Oct 21',
                    'status' => 'Paid',
                    'description' => 'Location lead ($40 credit used)',
                    'amount' => 110.0,
                    'qty' => 1,
                ],
            ],
        ];
    }
}
