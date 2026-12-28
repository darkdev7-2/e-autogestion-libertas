<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\NotificationService;
use App\Support\ClientPhone;
use App\Notifications\EmailLoginCode;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use InvalidArgumentException;
use SensitiveParameter;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailLoginChallenges
{
    public const CLIENT_BROWSER = 'client-browser';

    public const CLIENT_PHONE_SETUP = 'client-phone-setup';

    public const PROFESSIONAL_WEB = 'professional-web';

    public const PROFESSIONAL_API = 'professional-api';

    private const CHALLENGE_MINUTES = 15;

    private const CODE_MINUTES = 10;

    public function create(string $flow, User $user): string
    {
        $id = Str::random(48);
        $expires = now()->addMinutes(self::CHALLENGE_MINUTES);
        Cache::put($this->cacheKey($flow, $id), [
            'user_id' => $user->getKey(),
            'stamp' => $this->stamp($user),
            'expires' => $expires->timestamp,
            'last_request' => null,
            'reservation' => null,
            'code_expires' => null,
            'code_hash' => null,
        ], $expires);

        return $id;
    }

    public function cancel(string $flow, ?string $id): void
    {
        if ($id === null) {
            return;
        }

        $key = $this->cacheKey($flow, $id);
        $challenge = Cache::get($key);
        if ($challenge === null) {
            return;
        }

        try {
            Cache::lock('email-login-account:'.$challenge['user_id'], 60)->block(2, fn () => Cache::forget($key));
        } catch (LockTimeoutException) {
            // The session drops the challenge ID even if an operation holds the cache lock.
        }
    }

    public function pendingUser(string $flow, ?string $id): ?User
    {
        return $id === null ? null : $this->challengeUser(Cache::get($this->cacheKey($flow, $id)));
    }

    public function send(string $flow, ?string $id): string
    {
        $delivery = $this->withChallenge($flow, $id, $this->reserveDelivery(...));
        if (is_string($delivery)) {
            return $delivery;
        }

        $sent = $this->deliver($delivery['user'], $delivery['code'], $delivery['mailer']);

        return $this->withChallenge($flow, $id, function (string $flow, string $id, array $challenge) use ($delivery, $sent): string {
            if ($challenge['reservation'] !== $delivery['reservation']) {
                return 'busy';
            }

            $challenge['reservation'] = null;
            if ($sent) {
                $challenge['code_expires'] = min(now()->timestamp + self::CODE_MINUTES * 60, $challenge['expires']);
                $challenge['code_hash'] = $delivery['hash'];
            } else {
                $challenge['last_request'] = $delivery['previous_request'];
            }

            $this->saveChallenge($flow, $id, $challenge);

            return $sent ? 'sent' : 'mail_failed';
        });
    }

    private function reserveDelivery(string $flow, string $id, array $challenge, User $user): array|string
    {
        $previousRequest = $challenge['last_request'];
        if ($previousRequest !== null && $previousRequest + 60 > now()->timestamp) {
            return 'send_wait';
        }

        if (RateLimiter::hit('email-login-send:'.$user->getKey(), self::CHALLENGE_MINUTES * 60) > 3) {
            return 'send_limited';
        }

        $sms = $user->usesPhoneAccess() && in_array($flow, [self::CLIENT_BROWSER, self::CLIENT_PHONE_SETUP], true);
        $mailer = $sms ? null : $this->deliveryMailer();
        if (! $sms && ($mailer === null || ! filter_var($user->email, FILTER_VALIDATE_EMAIL))) {
            return 'mail_failed';
        }

        do {
            $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);
            $hash = $this->codeHash($id, $code);
        } while ($hash === $challenge['code_hash']);

        $reservation = Str::random(32);
        $challenge['reservation'] = $reservation;
        $challenge['last_request'] = now()->timestamp;
        $this->saveChallenge($flow, $id, $challenge);

        return compact('user', 'code', 'hash', 'mailer', 'reservation') + ['previous_request' => $previousRequest];
    }

    private function deliver(User $user, #[SensitiveParameter] string $code, ?string $mailer): bool
    {
        if ($mailer === null) {
            try {
                app(NotificationService::class)->deliverManualSms(
                    '+'.ClientPhone::key($user->phone), __('client_login_code.sms', ['code' => $code])
                );
                return true;
            } catch (\Throwable $exception) {
                Log::warning('Client SMS delivery failed.', ['user_id' => $user->id, 'exception_type' => $exception::class]);
                return false;
            }
        }

        try {
            $locale = app()->getLocale() === 'en' ? 'en' : 'fr';
            $user->notify((new EmailLoginCode($code, $mailer))->locale($locale));

            return true;
        } catch (TransportExceptionInterface|InvalidArgumentException $exception) {
            Log::warning('Login email code delivery failed.', ['user_id' => $user->getKey(), 'exception_type' => $exception::class]);

            return false;
        }
    }

    public function verify(string $flow, ?string $id, #[SensitiveParameter] string $code, ?User $expected = null): User|string
    {
        return $this->withChallenge($flow, $id, function (string $flow, string $id, array $challenge, User $user) use ($code, $expected): User|string {
            if ($expected !== null && ! hash_equals($this->stamp($user), $this->stamp($expected))) {
                return 'invalid';
            }

            $rateKey = 'email-login-verify:'.$user->getKey();
            if (RateLimiter::hit($rateKey, self::CODE_MINUTES * 60) > 5) {
                return 'verify_limited';
            }

            if ($challenge['code_hash'] === null || $challenge['code_expires'] <= now()->timestamp
                || ! preg_match('/\A[0-9]{6}\z/', $code) || ! hash_equals($challenge['code_hash'], $this->codeHash($id, $code))) {
                return 'invalid';
            }

            Cache::forget($this->cacheKey($flow, $id));
            RateLimiter::clear($rateKey);

            return $user;
        });
    }

    private function withChallenge(string $flow, ?string $id, callable $operation): array|string|User
    {
        if ($id === null || ! preg_match('/\A[a-zA-Z0-9]{48}\z/', $id)) {
            return 'expired';
        }

        $challenge = Cache::get($this->cacheKey($flow, $id));
        if ($challenge === null) {
            return 'expired';
        }

        // File-backed counters need a lock shared across all login challenges for the account.
        return Cache::lock('email-login-account:'.$challenge['user_id'], 60)->get(function () use ($flow, $id, $operation): array|string|User {
            $challenge = Cache::get($this->cacheKey($flow, $id));
            $user = $this->challengeUser($challenge);

            return $user ? $operation($flow, $id, $challenge, $user) : 'expired';
        }) ?: 'busy';
    }

    private function challengeUser(?array $challenge): ?User
    {
        if ($challenge === null || $challenge['expires'] <= now()->timestamp) {
            return null;
        }

        $user = User::query()->find($challenge['user_id']);

        // A pending challenge may predate the pause. Do not display, resend or accept it.
        if ($user?->usesPhoneAccess() && ! config('auth.client_sms_login')) {
            return null;
        }

        return $user && $user->isActive() && hash_equals($challenge['stamp'], $this->stamp($user)) ? $user : null;
    }

    private function deliveryMailer(): ?string
    {
        $mailer = config('mail.contact_mailer') === 'contact_relay' ? 'sendmail' : config('mail.default');
        if (! is_string($mailer)) {
            return null;
        }

        $configuration = $this->mailerConfig($mailer);
        if (($configuration['transport'] ?? null) === 'failover') {
            $mailer = $configuration['mailers'][0] ?? null;
            $configuration = is_string($mailer) ? $this->mailerConfig($mailer) : [];
        }

        $forcedRecipient = array_key_exists('to', $configuration) ? $configuration['to'] : config('mail.to');
        if (is_array($forcedRecipient) && isset($forcedRecipient['address'])) {
            return null;
        }

        $transport = $configuration['transport'] ?? null;
        $usable = in_array($transport, ['smtp', 'sendmail', 'ses', 'ses-v2', 'postmark', 'resend'], true)
            || ($transport === 'array' && app()->environment('local', 'testing'));

        return $usable ? $mailer : null;
    }

    private function mailerConfig(string $mailer): array
    {
        $configuration = config('mail.driver') ? config('mail') : config('mail.mailers.'.$mailer, []);
        if (! is_array($configuration)) {
            return [];
        }

        if (isset($configuration['url'])) {
            try {
                $configuration = array_replace($configuration, (new ConfigurationUrlParser)->parseConfiguration($configuration));
            } catch (InvalidArgumentException) {
                return [];
            }
            $configuration['transport'] = $configuration['driver'] ?? null;
        }

        return $configuration;
    }

    public function stamp(User $user): string
    {
        $identity = [
            $user->getKey(), $user->getAuthPassword(), $user->email, $user->getRawOriginal('email_verified_at'),
            $user->primaryRole(), $user->status, (int) $user->admin_mfa_version,
        ];
        if ($user->usesPhoneAccess()) {
            $identity[] = $user->phone;
            $identity[] = $user->getRawOriginal('phone_verified_at');
        }
        return hash('sha256', serialize($identity));
    }

    private function codeHash(string $id, #[SensitiveParameter] string $code): string
    {
        return hash_hmac('sha256', 'email-login-code:'.$id.':'.$code, (string) config('app.key'));
    }

    private function cacheKey(string $flow, string $id): string
    {
        return 'email-login:'.$flow.':'.$id;
    }

    private function saveChallenge(string $flow, string $id, array $challenge): void
    {
        Cache::put($this->cacheKey($flow, $id), $challenge, max(1, $challenge['expires'] - now()->timestamp));
    }
}
