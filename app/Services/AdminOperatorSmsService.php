<?php

namespace App\Services;

use App\Jobs\SendAdminOperatorSms;
use App\Models\CoffeeServiceRequest;
use App\Models\OperatorProfile;
use App\Models\User;
use App\Models\VendingRequest;
use App\Support\SmsTemplateRenderer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AdminOperatorSmsService
{
    public function __construct(
        private NearbyOperatorLocator $locator,
        private TwilioSmsService $twilio,
        private LeadService $leads,
    ) {}

    /**
     * What {{link}} becomes in a manual message: the selected lead's page while it is available, otherwise the home page.
     */
    public function messageLink(?string $referenceKey): string
    {
        $url = null;

        if (preg_match('/^(vending|coffee):(\d{1,18})$/', (string) $referenceKey, $matches) === 1) {
            $url = $this->leads->availableListingUrl($matches[1], (int) $matches[2]);
        }

        return $url ?? route('home');
    }

    /**
     * @return list<array{
     *     key: string,
     *     label: string,
     *     type: string,
     *     id: int,
     *     latitude: float,
     *     longitude: float,
     *     business_name: string,
     *     location: string
     * }>
     */
    public function referenceOptions(int $limit = 40): array
    {
        $vending = VendingRequest::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest('id')
            ->limit($limit)
            ->get(['id', 'business_name', 'city', 'state', 'address_or_zip', 'latitude', 'longitude']);

        $coffee = CoffeeServiceRequest::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest('id')
            ->limit($limit)
            ->get(['id', 'business_name', 'city', 'state', 'zip_code', 'latitude', 'longitude']);

        $options = [];

        foreach ($vending as $request) {
            $options[] = [
                'key' => 'vending:'.$request->id,
                'label' => 'Vending #'.$request->id.' — '.$request->business_name,
                'type' => 'vending',
                'id' => $request->id,
                'latitude' => (float) $request->latitude,
                'longitude' => (float) $request->longitude,
                'business_name' => $request->business_name,
                'location' => $this->formatLocation(
                    $request->city,
                    $request->state,
                    $request->address_or_zip,
                ),
            ];
        }

        foreach ($coffee as $request) {
            $options[] = [
                'key' => 'coffee:'.$request->id,
                'label' => 'Coffee #'.$request->id.' — '.$request->business_name,
                'type' => 'coffee',
                'id' => $request->id,
                'latitude' => (float) $request->latitude,
                'longitude' => (float) $request->longitude,
                'business_name' => $request->business_name,
                'location' => $this->formatLocation(
                    $request->city,
                    $request->state,
                    $request->zip_code,
                ),
            ];
        }

        return $options;
    }

    /**
     * @return array{
     *     operators: list<array<string, mixed>>,
     *     total: int,
     *     truncated: bool
     * }
     */
    public function listOperators(
        ?float $latitude,
        ?float $longitude,
        float $minMiles,
        ?float $maxMiles,
        ?string $search,
        int $limit = 500,
    ): array {
        if ($latitude !== null && $longitude !== null) {
            $operators = $this->locator->betweenMiles(
                $latitude,
                $longitude,
                $minMiles,
                $maxMiles,
                $search,
            );
        } else {
            $operators = $this->locator->searchable($search, $limit);
        }

        $total = $operators->count();
        $truncated = $total > $limit;
        $operators = $operators->take($limit)->values();

        return [
            'operators' => $operators->map(fn (OperatorProfile $operator): array => $this->serialize($operator))->all(),
            'total' => $total,
            'truncated' => $truncated,
        ];
    }

    /**
     * @param  list<int>  $operatorProfileIds
     */
    public function queueSend(array $operatorProfileIds, string $message, ?string $referenceKey = null): int
    {
        $message = $this->fillLink(trim($message), $referenceKey);

        if ($message === '') {
            throw ValidationException::withMessages([
                'message' => 'Message is required.',
            ]);
        }

        $ids = OperatorProfile::query()
            ->whereIn('id', $operatorProfileIds)
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($ids === []) {
            throw ValidationException::withMessages([
                'operator_ids' => 'Select at least one operator with a phone number.',
            ]);
        }

        SendAdminOperatorSms::dispatch($ids, $message);

        return count($ids);
    }

    /**
     * Text one number typed by the admin. Sent right away (not queued) so the admin sees Twilio's answer.
     *
     * @throws ValidationException
     */
    public function sendToNumber(string $toE164, string $message, User $admin): void
    {
        if (! $this->twilio->isEnabled()) {
            throw ValidationException::withMessages([
                'phone_number' => 'Twilio is switched off or incomplete. Finish the Twilio settings first.',
            ]);
        }

        try {
            $result = $this->twilio->send($toE164, $this->fillLink(trim($message)));
        } catch (RequestException $exception) {
            $reason = $exception->response->json('message') ?? 'HTTP '.$exception->response->status();

            throw ValidationException::withMessages([
                'phone_number' => 'Twilio did not accept the message: '.$reason,
            ]);
        } catch (ConnectionException) {
            throw ValidationException::withMessages([
                'phone_number' => 'Could not reach Twilio. Check the Twilio message log before trying again.',
            ]);
        }

        Log::info('Admin sent an SMS to a typed number.', [
            'admin_id' => $admin->id,
            'to_last4' => substr($toE164, -4),
            'sid' => $result['sid'],
        ]);
    }

    private function fillLink(string $message, ?string $referenceKey = null): string
    {
        if (! str_contains($message, '{link}')) {
            return $message;
        }

        return SmsTemplateRenderer::replace($message, ['link' => $this->messageLink($referenceKey)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(OperatorProfile $operator): array
    {
        return [
            'id' => $operator->id,
            'user_id' => $operator->user_id,
            'name' => trim($operator->first_name.' '.$operator->last_name),
            'email' => $operator->user?->email,
            'company_name' => $operator->company_name,
            'phone' => $operator->phone,
            'city' => $operator->city,
            'state' => $operator->state,
            'primary_city' => $operator->primary_city,
            'latitude' => $operator->latitude !== null ? (float) $operator->latitude : null,
            'longitude' => $operator->longitude !== null ? (float) $operator->longitude : null,
            'distance_miles' => $operator->getAttribute('distance_miles'),
        ];
    }

    private function formatLocation(?string $city, ?string $state, ?string $fallback = null): string
    {
        $parts = array_values(array_filter([
            filled($city) ? trim((string) $city) : null,
            filled($state) ? trim((string) $state) : null,
        ]));

        if ($parts !== []) {
            return implode(', ', $parts);
        }

        return filled($fallback) ? trim((string) $fallback) : '';
    }
}
