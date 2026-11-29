<?php

namespace App\Http\Requests\Operator;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAccountLeadAlertsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->operatorProfile !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email_lead_alerts' => ['required', 'boolean'],
        ];
    }
}
