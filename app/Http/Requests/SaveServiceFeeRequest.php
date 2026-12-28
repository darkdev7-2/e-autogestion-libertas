<?php

namespace App\Http\Requests;

use App\Models\ServiceRequest;
use App\Services\ServiceQuotePricing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveServiceFeeRequest extends FormRequest
{
    public function rules(): array
    {
        $maximum = $this->input('request_type') === ServiceRequest::TYPE_ASSURANCE
            ? ServiceQuotePricing::MAX_TOTAL - 1
            : ServiceQuotePricing::MAX_TOTAL;

        return [
            'label' => ['required', 'string', 'max:160'],
            'request_type' => ['required', Rule::in(ServiceRequest::requestTypes())],
            'fee' => ['required', 'integer', 'min:1', 'max:'.$maximum],
            'is_published' => ['required', 'boolean'],
        ];
    }
}
