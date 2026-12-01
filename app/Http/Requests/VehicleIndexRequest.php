<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VehicleIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'search' => Str::squish((string) $this->input('search', '')),
            'type_vehicule' => Str::lower(trim((string) $this->input('type_vehicule', ''))),
            'status' => Str::lower(trim((string) $this->input('status', ''))),
        ]);
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'type_vehicule' => ['nullable', 'string', Rule::in(['auto', 'moto', 'tricycle', 'camion'])],
            'status' => ['nullable', 'string', Rule::in(['actif', 'archive'])],
        ];
    }
}
