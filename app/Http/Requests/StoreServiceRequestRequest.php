<?php

namespace App\Http\Requests;

use App\Models\ServiceRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreServiceRequestRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'type_prestation' => trim((string) $this->input('type_prestation')),
            'description' => Str::squish((string) $this->input('description')),
        ]);
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => [
                'nullable',
                'integer',
                Rule::exists('vehicles', 'id')->where('user_id', $this->user()?->id),
            ],
            'type_prestation' => ['required', 'string', Rule::in(ServiceRequest::requestTypes())],
            'description' => ['required', 'string', 'max:2000'],
        ];
    }
}
