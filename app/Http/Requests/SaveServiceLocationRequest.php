<?php

namespace App\Http\Requests;

use App\Models\ServiceLocation;
use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveServiceLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', ServiceLocation::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:140'],
            'commune' => ['required', 'string', 'max:100'],
            'neighborhood' => ['nullable', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:240'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9](?:[ .()\-]*[0-9]){7,19}$/'],
            'opening_hours' => ['nullable', 'string', 'max:500'],
            'latitude' => ['required_with:longitude', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['required_with:latitude', 'nullable', 'numeric', 'between:-180,180'],
            'services' => ['required', 'array:'.implode(',', ServiceLocation::SERVICES), 'min:1'],
            'services.*' => ['required', 'array', 'min:1'],
            'services.*.*' => ['required', 'string', Rule::in(array_keys(Vehicle::TYPES))],
            'is_published' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'services.required' => __('nearby.services_required'),
            'latitude.required_with' => __('nearby.coordinates_required'),
            'longitude.required_with' => __('nearby.coordinates_required'),
        ];
    }
}
