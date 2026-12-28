<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation gérée par Policy dans le controller
    }

    protected function prepareForValidation(): void
    {
        $title = $this->input('title');
        $title = is_string($title) ? Str::squish($title) : $title;
        $type = $this->input('type');

        $this->merge([
            'title' => $title === '' ? null : $title,
            'type' => is_string($type) ? Str::lower(trim($type)) : $type,
        ]);
    }

    public function rules(): array
    {
        return [
            'vehicle_id'  => ['required', 'integer', Rule::exists('vehicles', 'id')->withoutTrashed()],
            'type'        => ['required', 'string', 'in:assurance,visite_technique,vignette,carte_grise,permis,autre'],
            'title'       => ['nullable', 'string', 'max:255'],
            'expiry_date' => ['nullable', 'date'],
            'start_date'  => ['nullable', 'date', Rule::when($this->filled('expiry_date'), ['before_or_equal:expiry_date'])],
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
