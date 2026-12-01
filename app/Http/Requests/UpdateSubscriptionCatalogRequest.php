<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubscriptionCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:120'],
            'summary' => ['required', 'string', 'max:500'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'included_benefits_text' => ['required', 'string', 'max:3000'],
            'referral_plan_code' => ['nullable', 'string', Rule::in(['starter', 'pro', 'enterprise'])],
            'referral_plan_days' => ['required', 'integer', 'min:0', 'max:365'],
            'referral_support_priority_days' => ['required', 'integer', 'min:0', 'max:365'],
        ];
    }
}
