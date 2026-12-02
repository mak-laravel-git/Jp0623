<?php

namespace App\Http\Requests\Admin\NotificationSetting;

use App\Services\NotificationSettingsService;
use App\Support\MailRecipientFilter;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'admin_emails' => ['present', 'array', 'max:'.NotificationSettingsService::MAX_RECIPIENTS],
            'admin_emails.*' => [
                'required',
                'string',
                'email',
                'max:255',
                'distinct:ignore_case',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (MailRecipientFilter::isBlocked((string) $value)) {
                        $fail('This looks like a fake or test address and cannot receive email.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'admin_emails' => 'email addresses',
            'admin_emails.*' => 'email address',
        ];
    }

    /**
     * Drop the empty rows of the form.
     */
    protected function prepareForValidation(): void
    {
        $emails = $this->input('admin_emails', []);

        if (is_array($emails)) {
            $this->merge([
                'admin_emails' => array_values(array_filter(
                    array_map(fn (mixed $email): string => trim((string) $email), $emails),
                    fn (string $email): bool => $email !== '',
                )),
            ]);
        }
    }
}
