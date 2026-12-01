<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation gérée par Policy dans le controller
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => Str::squish((string) $this->input('title', '')),
            'type' => Str::lower(trim((string) $this->input('type', ''))),
            'start_date' => trim((string) $this->input('start_date', '')),
            'expiry_date' => trim((string) $this->input('expiry_date', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'vehicle_id'  => ['required', 'integer', 'exists:vehicles,id'],
            'type'        => ['required', 'string', 'in:assurance,visite_technique,vignette,carte_grise,permis,autre'],
            'title'       => ['nullable', 'string', 'max:255'],
            'expiry_date' => ['nullable', 'date'],
            'start_date'  => ['nullable', 'date', 'before_or_equal:expiry_date'],
            'amount'      => ['nullable', 'numeric', 'min:0'],
            'file'        => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.before_or_equal' => 'La date de début doit être antérieure ou égale à la date de fin.',
            'file.required'              => 'Un justificatif est obligatoire.',
            'file.mimes'                 => 'Format accepté : PDF, JPG, PNG.',
            'file.max'                   => 'Le fichier ne doit pas dépasser 5 Mo.',
        ];
    }
}
