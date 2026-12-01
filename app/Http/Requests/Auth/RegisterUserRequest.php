<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;

class RegisterUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = Str::squish((string) $this->input('name', ''));
        $email = Str::lower(trim((string) $this->input('email', '')));
        $rawPhone = trim((string) $this->input('phone', ''));
        $phoneDigits = preg_replace('/\D+/', '', $rawPhone) ?? '';
        $phone = str_starts_with($rawPhone, '+') && $phoneDigits !== ''
            ? '+' . $phoneDigits
            : $phoneDigits;

        $this->merge([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:25', 'regex:/^\+?[0-9]{8,20}$/', 'unique:' . User::class],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::default()->min(8)->mixedCase()->numbers()],
        ];
    }
}
