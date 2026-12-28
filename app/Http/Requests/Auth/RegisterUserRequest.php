<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\ClientPhone;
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
        $email = Str::lower(trim((string) $this->input('email', ''))) ?: null;
        $phone = ClientPhone::normalize((string) $this->input('phone', ''));

        $this->merge([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
        ]);

        $code = $this->input('commercial_code');
        if (is_string($code)) {
            $this->merge(['commercial_code' => Str::upper(trim($code)) ?: null]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{8,19}$/D', 'unique:' . User::class],
            'email' => [config('auth.client_sms_login') ? 'nullable' : 'required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::default()->min(8)->mixedCase()->numbers()],
            'commercial_code' => ['nullable', 'string', 'regex:/\ALIB-[A-Z0-9]{8}\z/'],
        ];
    }

    public function messages(): array
    {
        return [
            'commercial_code.regex' => __('commercial.invalid_code'),
            'email.required' => __('client_phone.signup_email_required'),
        ];
    }
}
