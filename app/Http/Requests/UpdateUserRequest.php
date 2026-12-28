<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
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
            'role' => Str::lower(trim((string) $this->input('role', ''))),
            'phone' => $this->normalizePhone((string) $this->input('phone', '')) ?: null,
        ]);
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => [$this->input('role') === 'client' ? 'nullable' : 'required', 'string', 'lowercase', 'email', 'max:255', Rule::unique((new User())->getTable(), 'email')->ignore($user)],
            'role'     => ['required', 'in:admin,prestataire,collaborateur,partner,client,commercial'],
            'phone'    => ['nullable', 'required_without:email', 'string', 'max:20', 'regex:/^\+?[0-9]{8,19}$/D'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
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
