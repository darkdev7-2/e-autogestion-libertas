<?php

namespace App\Http\Requests;

use App\Models\PublicServiceRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePublicServiceRequestRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'full_name' => trim((string) $this->input('full_name', '')),
            'phone' => trim((string) $this->input('phone', '')),
            'email' => trim((string) $this->input('email', '')),
            'immatriculation' => strtoupper(trim((string) $this->input('immatriculation', ''))),
            'vehicle_make' => trim((string) $this->input('vehicle_make', '')),
            'vehicle_model' => trim((string) $this->input('vehicle_model', '')),
            'pickup_mode' => trim((string) $this->input('pickup_mode', '')),
            'pickup_address' => trim((string) $this->input('pickup_address', '')),
            'notes' => trim((string) $this->input('notes', '')),
            'website_url' => trim((string) $this->input('website_url', '')),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'immatriculation' => ['required', 'string', 'max:50'],
            'type_vehicule' => ['required', 'string', Rule::in(array_keys(PublicServiceRequest::technicalVisitVehicleTypes()))],
            'vehicle_make' => ['nullable', 'string', 'max:120'],
            'vehicle_model' => ['nullable', 'string', 'max:120'],
            'requested_date' => ['required', 'date', 'after_or_equal:today'],
            'requested_time' => ['required', 'date_format:H:i'],
            'pickup_mode' => ['required', Rule::in(PublicServiceRequest::pickupModes())],
            'pickup_address' => ['nullable', 'string', 'max:1000', 'required_if:pickup_mode,'.PublicServiceRequest::PICKUP_AUTOSUR],
            'notes' => ['nullable', 'string', 'max:2000'],
            'website_url' => ['nullable', 'string', 'max:255'],
        ];
    }
}
