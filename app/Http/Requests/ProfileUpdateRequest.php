<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => Str::squish((string) $this->input('name', '')),
            'phone' => $this->normalizePhone((string) $this->input('phone', '')),
            'address' => Str::squish((string) $this->input('address', '')),
            'city' => Str::squish((string) $this->input('city', '')),
            'email' => Str::lower(trim((string) $this->input('email', ''))) ?: null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{8,19}$/D', Rule::unique(User::class)->ignore($this->user()->id),
                Rule::when($this->user()->usesPhoneAccess(), Rule::in([$this->user()->phone]))],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'email' => [
                $this->user()->usesPhoneAccess() ? 'nullable' : 'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];
    }

    private function normalizePhone(string $phone): string
    {
        $trimmed = trim($phone);
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if ($digits === '') {
            return '';
        }

        return str_starts_with($trimmed, '+') ? '+' . $digits : $digits;
    }
}
