<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdateDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation gérée par Policy dans le controller
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => Str::squish((string) $this->input('title', '')),
            'start_date' => trim((string) $this->input('start_date', '')),
            'expiry_date' => trim((string) $this->input('expiry_date', '')),
            'status' => Str::lower(trim((string) $this->input('status', ''))),
        ]);
    }

    public function rules(): array
    {
        return [
            'title'       => ['nullable', 'string', 'max:255'],
            'start_date'  => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'amount'      => ['nullable', 'numeric', 'min:0'],
            'file'        => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'status'      => ['nullable', 'in:valid,expired,archived'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => 'Format accepté : PDF, JPG, PNG.',
            'file.max'   => 'Le fichier ne doit pas dépasser 5 Mo.',
        ];
    }
}
