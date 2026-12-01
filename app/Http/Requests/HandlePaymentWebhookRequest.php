<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HandlePaymentWebhookRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'gateway' => $this->route('gateway'),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'gateway' => ['required', 'string', Rule::in(['fedapay'])],
        ];
    }
}
