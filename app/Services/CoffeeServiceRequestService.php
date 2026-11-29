<?php

namespace App\Services;

use App\Concerns\ComparesLeadLocation;
use App\Enums\OperatorSmsStatus;
use App\Jobs\NotifyNearbyOperatorsByEmail;
use App\Jobs\NotifyNearbyOperatorsOfLead;
use App\Models\CoffeeServiceRequest;
use App\Models\LeadPurchase;
use App\Services\Concerns\FiltersLeadSaleStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class CoffeeServiceRequestService
{
    use ComparesLeadLocation, FiltersLeadSaleStatus;

    /** Columns an edit leaves alone when the address was not changed. */
    private const LOCATION_FIELDS = ['zip_code', 'address', 'city', 'state', 'postal_code', 'latitude', 'longitude'];

    /**
     * @return LengthAwarePaginator<int, CoffeeServiceRequest>
     */
    public function paginate(
        ?string $search = null,
        ?string $status = null,
        ?string $sale = null,
        int $perPage = 10,
    ): LengthAwarePaginator {
        $search = trim((string) $search);
        $status = filled($status) ? (string) $status : null;
        $sale = filled($sale) ? (string) $sale : null;

        $query = CoffeeServiceRequest::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('business_name', 'like', "%{$search}%")
                        ->orWhere('contact_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('zip_code', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('state', 'like', "%{$search}%")
                        ->orWhere('postal_code', 'like', "%{$search}%");
                });
            })
            ->when($status !== null, fn ($query) => $query->where('status', $status));

        $this->applyLeadSaleFilter($query, $sale);
        $this->withLeadSaleExists($query);

        return $this->castLeadSaleFlags(
            $query
                ->latest()
                ->paginate($perPage)
                ->withQueryString(),
        );
    }

    /**
     * @return array{name: string, email: string, purchase_status: string}|null
     */
    public function prepareForAdminShow(CoffeeServiceRequest $coffeeServiceRequest): ?array
    {
        return $this->loadLeadSaleForAdmin($coffeeServiceRequest);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): CoffeeServiceRequest
    {
        $data['terms_accepted'] = (bool) ($data['terms_accepted'] ?? false);
        $data['sms_consent'] = (bool) ($data['sms_consent'] ?? false);
        $data['status'] = CoffeeServiceRequest::STATUS_NEW;
        $data['operator_sms_status'] = OperatorSmsStatus::PENDING->value;
        $data['operator_sms_sent_count'] = 0;
        $data['operator_sms_failed_count'] = 0;
        $data['operator_sms_provider_status'] = null;
        $data['operator_sms_note'] = 'Waiting to notify nearby operators.';
        $data['operator_sms_notified_at'] = null;
        $data['notes'] = filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null;

        $wasPricedOnCreate = array_key_exists('price', $data) && $data['price'] !== null && $data['price'] !== '';

        if ($wasPricedOnCreate) {
            $data['price'] = max(1, (int) $data['price']);
        } else {
            $data['price'] = null;
            $data['operator_sms_note'] = 'Waiting for an admin to set a price before notifying operators.';
        }

        $data = $this->normalizeLocation($data);

        $coffeeServiceRequest = CoffeeServiceRequest::create($data);

        if ($wasPricedOnCreate) {
            NotifyNearbyOperatorsOfLead::dispatch('coffee', $coffeeServiceRequest->id);
            NotifyNearbyOperatorsByEmail::dispatch('coffee', $coffeeServiceRequest->id);
        }

        return $coffeeServiceRequest;
    }

    /**
     * @param  array{status?: string, price?: int}  $data
     */
    public function update(CoffeeServiceRequest $coffeeServiceRequest, array $data): CoffeeServiceRequest
    {
        $updates = [];
        $becamePriced = false;

        if (array_key_exists('status', $data)) {
            $updates['status'] = $data['status'];
        }

        if (array_key_exists('price', $data)) {
            if ($this->hasPaidPurchase($coffeeServiceRequest)) {
                throw ValidationException::withMessages([
                    'price' => 'Price cannot be changed after this lead has been sold.',
                ]);
            }

            $previousPrice = $coffeeServiceRequest->price;
            $updates['price'] = max(1, (int) $data['price']);
            $becamePriced = $previousPrice === null || (int) $previousPrice < 1;
        }

        if ($updates !== []) {
            $coffeeServiceRequest->update($updates);
        }

        if ($becamePriced) {
            NotifyNearbyOperatorsOfLead::dispatch('coffee', $coffeeServiceRequest->id);
            NotifyNearbyOperatorsByEmail::dispatch('coffee', $coffeeServiceRequest->id);
        }

        return $coffeeServiceRequest->refresh();
    }

    /**
     * Correct what a lead says. Price, status and consent are never changed here, and nobody is
     * notified, whether or not the lead has been sold.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateDetails(CoffeeServiceRequest $coffeeServiceRequest, array $data): CoffeeServiceRequest
    {
        $data = Arr::except($data, ['price', 'status', 'terms_accepted', 'sms_consent']);

        if (array_key_exists('notes', $data)) {
            $data['notes'] = filled($data['notes']) ? trim((string) $data['notes']) : null;
        }

        $data = $this->locationIsUnchanged($coffeeServiceRequest, $data)
            ? Arr::except($data, self::LOCATION_FIELDS)
            : $this->normalizeLocation($data);

        $coffeeServiceRequest->update($data);

        return $coffeeServiceRequest->refresh();
    }

    public function updateStatus(CoffeeServiceRequest $coffeeServiceRequest, string $status): CoffeeServiceRequest
    {
        return $this->update($coffeeServiceRequest, ['status' => $status]);
    }

    public function hasPaidPurchase(CoffeeServiceRequest $coffeeServiceRequest): bool
    {
        return $coffeeServiceRequest->leadPurchases()
            ->where('status', LeadPurchase::STATUS_PAID)
            ->exists();
    }

    public function delete(CoffeeServiceRequest $coffeeServiceRequest): void
    {
        $coffeeServiceRequest->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeLocation(array $data): array
    {
        $city = trim((string) ($data['city'] ?? ''));
        $state = trim((string) ($data['state'] ?? ''));
        $address = filled($data['address'] ?? null) ? trim((string) $data['address']) : null;
        $postalCode = filled($data['postal_code'] ?? null) ? trim((string) $data['postal_code']) : null;

        $data['city'] = $city;
        $data['state'] = $state;
        $data['address'] = $address;
        $data['postal_code'] = $postalCode;
        $data['latitude'] = $data['latitude'] ?? null;
        $data['longitude'] = $data['longitude'] ?? null;

        if (filled($data['zip_code'] ?? null)) {
            $data['zip_code'] = trim((string) $data['zip_code']);
        } elseif ($postalCode !== null) {
            $data['zip_code'] = $postalCode;
        } else {
            $data['zip_code'] = trim("{$city}, {$state}");
        }

        return $data;
    }
}
