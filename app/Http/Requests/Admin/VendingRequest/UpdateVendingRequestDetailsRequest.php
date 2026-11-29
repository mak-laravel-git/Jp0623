<?php

namespace App\Http\Requests\Admin\VendingRequest;

use App\Concerns\ComparesLeadLocation;
use App\Models\LocationType;
use App\Models\VendingRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * An admin correcting the details of an existing vending lead. The same rules as creating one, except
 * that price, status and consent are not editable here, and values the lead already has stay valid.
 */
class UpdateVendingRequestDetailsRequest extends StoreVendingRequestRequest
{
    use ComparesLeadLocation;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $lead = $this->lead();
        $rules = Arr::except(parent::rules(), ['price', 'terms_accepted']);

        // The saved choice stays allowed even if it has since been switched off or renamed.
        $rules['location_type'] = [
            'required',
            'string',
            'max:255',
            Rule::in([
                ...LocationType::query()->where('is_active', true)->pluck('name')->all(),
                $lead->location_type,
            ]),
        ];

        foreach ([
            'placement' => VendingRequest::PLACEMENTS,
            'food_on_site' => VendingRequest::YES_NO,
            'comparing_quotes' => VendingRequest::YES_NO,
            'machine_count' => VendingRequest::MACHINE_COUNTS,
            'existing_vending' => VendingRequest::EXISTING_VENDING,
        ] as $field => $options) {
            $rules[$field] = ['required', 'string', Rule::in([...$options, $lead->getAttribute($field)])];
        }

        $rules['machine_interests.*'] = [
            'string',
            Rule::in([...VendingRequest::MACHINE_INTERESTS, ...($lead->machine_interests ?? [])]),
        ];

        // The public form has no note, so a lead saved as "Other" without one may stay that way.
        if ($lead->location_type === VendingRequest::OTHER_LOCATION_TYPE && blank($lead->location_type_note)) {
            $rules['location_type_note'] = ['nullable', 'string', 'max:500'];
        }

        if ($this->locationIsUnchanged($lead, $this->all())) {
            $rules['address_or_zip'] = ['nullable', 'string'];
            $rules['city'] = ['nullable', 'string'];
            $rules['state'] = ['nullable', 'string'];
            $rules['latitude'] = ['nullable', 'numeric'];
            $rules['longitude'] = ['nullable', 'numeric'];
        }

        return $rules;
    }

    private function lead(): VendingRequest
    {
        /** @var VendingRequest $lead */
        $lead = $this->route('vending_request');

        return $lead;
    }
}
