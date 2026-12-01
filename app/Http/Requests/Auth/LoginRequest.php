<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $login = trim((string) $this->input('email'));

        if ($login !== '' && ! filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $login = $this->normalizePhone($login);
        }

        $this->merge([
            'email' => $login,
            'auth_space' => (string) ($this->route('auth_space') ?? $this->input('auth_space', 'client')),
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
            'email' => ['required', 'string'], // Removed 'email' rule to allow phone
            'password' => ['required', 'string'],
            'auth_space' => ['required', 'string', 'in:client,partner,admin'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $space = (string) $this->input('auth_space', 'client');
        $login = (string) $this->input('email');

        try {
            $user = $this->resolveUserForLogin($login);

            if (! $user instanceof User || ! Hash::check((string) $this->input('password'), (string) $user->password)) {
                RateLimiter::hit($this->throttleKey(), 900); // 15 min decay

                throw ValidationException::withMessages([
                    'email' => trans('auth.failed'),
                ]);
            }

            Auth::login($user, $this->boolean('remember'));
        } catch (\Illuminate\Database\QueryException $e) {
            Log::critical('Authentication failed because the database is unavailable.', [
                'error' => $e->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'email' => __('Connexion temporairement indisponible. Réessayez dans un instant.'),
            ]);
        }

        // Status Check
        $user = Auth::user();
        if (! $user instanceof User || ! $user->isActive()) {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Votre compte a été désactivé. Contactez le support.',
            ]);
        }

        $allowedRoles = match ($space) {
            'admin' => User::backofficeRoles(),
            'partner' => ['partner'],
            default => ['client'],
        };

        if (! $user->hasAnyAppRole($allowedRoles)) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => __('Ces identifiants ne permettent pas d’accéder à cet espace.'),
            ]);
        }

        // Garantit que les comptes historiques gardent un rôle Spatie cohérent
        // avec la colonne applicative avant l'accès aux middlewares de panel.
        $user->syncAppRole();

        RateLimiter::clear($this->throttleKey());
    }

    private function resolveUserForLogin(string $login): ?User
    {
        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return User::query()
                ->whereRaw('LOWER(email) = ?', [Str::lower($login)])
                ->first();
        }

        return User::query()
            ->whereIn('phone', $this->phoneLoginCandidates($this->normalizePhone($login)))
            ->first();
    }

    /**
     * @return list<string>
     */
    private function phoneLoginCandidates(string $phone): array
    {
        $withoutPlus = ltrim($phone, '+');

        return array_values(array_unique(array_filter([
            $phone,
            $withoutPlus,
            $withoutPlus !== '' ? '+' . $withoutPlus : null,
        ])));
    }

    private function normalizePhone(string $phone): string
    {
        return preg_replace('/[^0-9+]/', '', $phone) ?? $phone;
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (!RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')) . '|' . $this->input('auth_space', 'client') . '|' . $this->ip());
    }
}
