<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdateClientLifecycleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'action' => Str::lower(trim((string) $this->input('action', ''))),
        ]);
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'in:verify,resend_verification,resend_invitation,suspend,reactivate'],
        ];
    }
}
