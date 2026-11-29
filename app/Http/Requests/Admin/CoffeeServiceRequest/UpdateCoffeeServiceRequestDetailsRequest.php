<?php

namespace App\Http\Requests\Admin\CoffeeServiceRequest;

use App\Concerns\ComparesLeadLocation;
use App\Models\CoffeeServiceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;

/**
 * An admin correcting the details of an existing coffee lead. The same rules as creating one, except
 * that price, status and consent are not editable here.
 */
class UpdateCoffeeServiceRequestDetailsRequest extends StoreCoffeeServiceRequestRequest
{
    use ComparesLeadLocation;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var CoffeeServiceRequest $lead */
        $lead = $this->route('coffee_service_request');
        $rules = Arr::except(parent::rules(), ['price', 'terms_accepted']);

        if ($this->locationIsUnchanged($lead, $this->all())) {
            $rules['zip_code'] = ['nullable', 'string'];
            $rules['city'] = ['nullable', 'string'];
            $rules['state'] = ['nullable', 'string'];
            $rules['latitude'] = ['nullable', 'numeric'];
            $rules['longitude'] = ['nullable', 'numeric'];
        }

        return $rules;
    }
}
