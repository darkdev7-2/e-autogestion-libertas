<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientSubscriptionCheckoutRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $plan = $this->input('plan');
        if (is_string($plan)) {
            $this->merge(['plan' => strtolower(trim($plan))]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plan' => ['required', 'string', Rule::in(['starter', 'pro'])],
        ];
    }
}
