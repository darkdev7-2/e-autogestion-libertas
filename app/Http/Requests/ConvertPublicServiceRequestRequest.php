<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConvertPublicServiceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'client')),
            ],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator): void {
                if ($this->filled('vehicle_id') && ! $this->filled('client_id')) {
                    $validator->errors()->add('vehicle_id', __('Choisissez d’abord un client AutoSûr avant de rattacher un véhicule existant.'));
                }
            },
        ];
    }
}
