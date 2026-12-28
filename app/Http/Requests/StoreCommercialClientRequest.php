<?php

namespace App\Http\Requests;

use App\Support\CommercialClientDetails;
use Illuminate\Foundation\Http\FormRequest;

class StoreCommercialClientRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(CommercialClientDetails::normalize($this->all()));
    }

    public function rules(): array
    {
        return CommercialClientDetails::rules();
    }

    public function attributes(): array
    {
        return CommercialClientDetails::attributes();
    }
}
