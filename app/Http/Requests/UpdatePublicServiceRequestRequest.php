<?php

namespace App\Http\Requests;

use App\Models\PublicServiceRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePublicServiceRequestRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'status' => trim((string) $this->input('status', '')),
            'admin_notes' => trim((string) $this->input('admin_notes', '')),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(PublicServiceRequest::statuses())],
            'admin_notes' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
