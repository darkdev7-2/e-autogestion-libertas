<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'subject' => Str::squish((string) $this->input('subject', '')),
            'priority' => Str::lower(trim((string) $this->input('priority', ''))),
            'message' => trim((string) $this->input('message', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'subject'    => ['required', 'string', 'max:255'],
            'priority'   => ['required', 'in:low,medium,high'],
            'message'    => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'attachment.mimes' => 'Format accepté : PDF, JPG, PNG.',
            'attachment.max'   => 'La pièce jointe ne doit pas dépasser 5 Mo.',
        ];
    }
}
