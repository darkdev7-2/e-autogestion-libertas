<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => Str::squish((string) $this->input('name', '')),
            'email' => Str::lower(trim((string) $this->input('email', ''))) ?: null,
            'phone' => $this->normalizePhone((string) $this->input('phone', '')),
            'address' => Str::squish((string) $this->input('address', '')),
            'city' => Str::squish((string) $this->input('city', '')),
            'status' => Str::lower(trim((string) $this->input('status', ''))),
        ]);
    }

    public function rules(): array
    {
        $client = $this->route('client');

        return [
            'name'    => ['required', 'string', 'max:255'],
            'email'   => ['nullable', 'string', 'lowercase', 'email', 'max:255', Rule::unique((new User())->getTable(), 'email')->ignore($client)],
            'phone'   => ['required', 'string', 'regex:/^\+?[0-9]{8,19}$/D'],
            'address' => ['nullable', 'string', 'max:255'],
            'city'    => ['nullable', 'string', 'max:100'],
            'status'  => ['required', 'in:active,inactive'],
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
