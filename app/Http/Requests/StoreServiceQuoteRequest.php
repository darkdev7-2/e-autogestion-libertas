<?php

namespace App\Http\Requests;

use App\Services\ServiceQuotePricing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $maximum = 'max:'.ServiceQuotePricing::MAX_TOTAL;

        return [
            'amount' => ['nullable', 'integer', 'min:1', $maximum],
            'tariff' => ['nullable', 'string', 'max:40'],
            'catalog_version' => ['nullable', 'string', 'size:64'],
            'external_amount' => ['nullable', 'integer', 'min:0', $maximum],
            'partner_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'partner')),
            ],
        ];
    }
}
