<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientSubscriptionCheckoutRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'plan' => strtolower(trim((string) $this->input('plan', ''))),
            'payment_method' => strtolower(trim((string) $this->input('payment_method', 'card'))),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plan' => ['required', 'string', Rule::in(['starter', 'pro'])],
            'payment_method' => [
                Rule::requiredIf(fn (): bool => $this->input('plan') === 'pro'),
                'nullable',
                'string',
                Rule::in(['mtn_open', 'moov', 'card']),
            ],
        ];
    }
}
