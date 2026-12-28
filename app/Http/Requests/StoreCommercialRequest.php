<?php

namespace App\Http\Requests;

class StoreCommercialRequest extends StoreUserRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['role' => 'commercial']);

        parent::prepareForValidation();
    }
}
