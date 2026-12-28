<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach ($this->only(['name', 'email', 'phone', 'address', 'city']) as $value) {
            if (is_array($value)) {
                return; // Let the field's string rule reject structured input.
            }
        }

        $this->merge([
            'name' => Str::squish((string) $this->input('name', '')),
            'email' => Str::lower(trim((string) $this->input('email', ''))) ?: null,
            'phone' => $this->normalizePhone((string) $this->input('phone', '')),
            'address' => Str::squish((string) $this->input('address', '')),
            'city' => Str::squish((string) $this->input('city', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name'    => ['required', 'string', 'max:255'],
            'email'   => ['nullable', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'phone'   => ['required', 'string', 'regex:/^\+?[0-9]{8,19}$/D'],
            'address' => ['nullable', 'string', 'max:255'],
            'city'    => ['nullable', 'string', 'max:100'],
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
