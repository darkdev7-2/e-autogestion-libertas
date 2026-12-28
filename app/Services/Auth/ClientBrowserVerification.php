<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\Cookie as BrowserCookie;

class ClientBrowserVerification
{
    public const COOKIE = 'autosur_client_browser';

    public const VERIFICATION_ONLY = 'client_login.email_verification_only';

    private const SESSION_KEY = 'client_login.browser_challenge';

    private const BROWSER_DAYS = 30;

    public function __construct(private readonly EmailLoginChallenges $challenges) {}

    public function appliesTo(User $client): bool
    {
        return $client->primaryRole() === 'client' && $client->isActive()
            && ($client->usesPhoneAccess() || $client->hasVerifiedEmail());
    }

    public function recognizes(Request $request, User $client): bool
    {
        $value = $request->cookie(self::COOKIE);
        if (! $this->appliesTo($client) || ! $client->hasVerifiedContact() || ! is_string($value)) {
            return false;
        }

        [$expires, $proof] = array_pad(explode('.', $value, 2), 2, '');

        return ctype_digit($expires) && (int) $expires > now()->timestamp
            && hash_equals($this->browserProof($client, (int) $expires), $proof);
    }

    public function trustedCookie(Request $request, User $client): BrowserCookie
    {
        $expires = now()->addDays(self::BROWSER_DAYS)->timestamp;

        return BrowserCookie::create(self::COOKIE, $expires.'.'.$this->browserProof($client, $expires), $expires,
            '/', null, $request->isSecure() || config('session.secure'), true, false, 'lax');
    }

    public function begin(Request $request, User $client): string
    {
        $id = $this->challenges->create(EmailLoginChallenges::CLIENT_BROWSER, $client);
        $request->session()->regenerate(true);
        $request->session()->put(self::SESSION_KEY, ['id' => $id, 'remember' => $request->boolean('remember')]);

        return $this->send($request);
    }

    public function clear(Request $request): void
    {
        $this->challenges->cancel(EmailLoginChallenges::CLIENT_BROWSER, $this->challengeId($request));
        $request->session()->forget(self::SESSION_KEY);
    }

    public function pendingClient(Request $request): ?User
    {
        return $this->challenges->pendingUser(EmailLoginChallenges::CLIENT_BROWSER, $this->challengeId($request));
    }

    public function send(Request $request): string
    {
        return $this->challenges->send(EmailLoginChallenges::CLIENT_BROWSER, $this->challengeId($request));
    }

    /** @return array{client: User, remember: bool}|string */
    public function confirm(Request $request, #[SensitiveParameter] string $code): array|string
    {
        $result = $this->challenges->verify(EmailLoginChallenges::CLIENT_BROWSER, $this->challengeId($request), $code);
        if (is_string($result)) {
            return $result;
        }

        if ($result->usesPhoneAccess()) {
            $result = DB::transaction(function () use ($result): ?User {
                $current = User::lockForUpdate()->find($result->id);
                if (! $current || $this->challenges->stamp($current) !== $this->challenges->stamp($result)) {
                    return null;
                }
                if (! $current->hasVerifiedContact()) {
                    $current->forceFill(['phone_verified_at' => now()])->save();
                }
                return $current;
            });
            if ($result === null) {
                return 'expired';
            }
        }

        $remember = (bool) $request->session()->pull(self::SESSION_KEY.'.remember');
        $request->session()->forget(self::SESSION_KEY);

        return ['client' => $result, 'remember' => $remember];
    }

    private function challengeId(Request $request): ?string
    {
        $id = $request->session()->get(self::SESSION_KEY.'.id');

        return is_string($id) ? $id : null;
    }

    private function stamp(User $client): string
    {
        $identity = [
            $client->getKey(), $client->getAuthPassword(), $client->email, $client->getRawOriginal('email_verified_at'),
        ];
        if ($client->usesPhoneAccess()) {
            $identity[] = $client->phone;
            $identity[] = $client->getRawOriginal('phone_verified_at');
        }
        return hash('sha256', serialize($identity));
    }

    private function browserProof(User $client, int $expires): string
    {
        return hash_hmac('sha256', 'client-browser:'.$this->stamp($client).':'.$expires, (string) config('app.key'));
    }
}
