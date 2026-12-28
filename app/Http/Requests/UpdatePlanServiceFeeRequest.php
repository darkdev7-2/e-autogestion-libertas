<?php

namespace App\Http\Requests;

use App\Models\ServiceFee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanServiceFeeRequest extends FormRequest
{
    public function rules(): array
    {
        $serviceFee = $this->route('serviceFee');

        return [
            'mode' => ['required', Rule::in([ServiceFee::MODE_CATALOGUE, ServiceFee::MODE_FIXED, ServiceFee::MODE_INCLUDED])],
            'fee' => ['exclude_unless:mode,'.ServiceFee::MODE_FIXED, 'required', 'integer', 'min:1', 'max:'.($serviceFee->fee - 1)],
        ];
    }

    public function messages(): array
    {
        return ['fee.max' => __('Le tarif préférentiel doit être inférieur au tarif catalogue.')];
    }
}
