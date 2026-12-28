<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

class ProfessionalLoginVerification
{
    public const VERIFIED = 'professional_login.verified';

    private const PENDING = 'professional_login.pending';

    public function __construct(private readonly EmailLoginChallenges $challenges) {}

    public function loginRoute(User $user): string
    {
        return match (true) {
            $user->isBackofficeUser() => 'admin.login',
            $user->isPartnerUser() => 'partner.login',
            $user->isCommercialUser() => 'commercial.login',
            default => 'client.login',
        };
    }

    public function stamp(User $user): string
    {
        return hash_hmac('sha256', 'professional-email:'.$this->challenges->stamp($user), (string) config('app.key'));
    }

    public function tokenAbility(User $user): string
    {
        return 'professional:email:'.$this->stamp($user);
    }

    public function beginWeb(Request $request, User $user, string $loginRoute): string
    {
        $id = $this->challenges->create(EmailLoginChallenges::PROFESSIONAL_WEB, $user);
        $request->session()->regenerate(true);
        $request->session()->put(self::PENDING, ['id' => $id, 'login_route' => $loginRoute]);

        return $this->sendWeb($request);
    }

    public function pendingWebUser(Request $request): ?User
    {
        return $this->challenges->pendingUser(EmailLoginChallenges::PROFESSIONAL_WEB, $this->webChallengeId($request));
    }

    public function pendingLoginRoute(Request $request): string
    {
        return $request->session()->get(self::PENDING.'.login_route', 'admin.login');
    }

    public function sendWeb(Request $request): string
    {
        return $this->challenges->send(EmailLoginChallenges::PROFESSIONAL_WEB, $this->webChallengeId($request));
    }

    public function verifyWeb(Request $request, #[SensitiveParameter] string $code): User|string
    {
        $result = $this->challenges->verify(EmailLoginChallenges::PROFESSIONAL_WEB, $this->webChallengeId($request), $code);

        return is_string($result) ? $result : $this->confirmAddress($result);
    }

    public function clearWeb(Request $request): void
    {
        $this->challenges->cancel(EmailLoginChallenges::PROFESSIONAL_WEB, $this->webChallengeId($request));
        $request->session()->forget(self::PENDING);
    }

    /** @return array{challenge: string, status: string} */
    public function beginApi(User $user): array
    {
        $id = $this->challenges->create(EmailLoginChallenges::PROFESSIONAL_API, $user);
        $status = $this->challenges->send(EmailLoginChallenges::PROFESSIONAL_API, $id);

        if ($status !== 'sent') {
            $this->challenges->cancel(EmailLoginChallenges::PROFESSIONAL_API, $id);
        }

        return ['challenge' => $id, 'status' => $status];
    }

    public function verifyApi(User $user, string $challenge, #[SensitiveParameter] string $code): User|string
    {
        $result = $this->challenges->verify(EmailLoginChallenges::PROFESSIONAL_API, $challenge, $code, $user);

        return is_string($result) ? $result : $this->confirmAddress($result);
    }

    private function confirmAddress(User $user): User|string
    {
        return DB::transaction(function () use ($user): User|string {
            $current = User::query()->lockForUpdate()->find($user->getKey());
            if (! $current || ! $current->isActive() || ! $current->requiresProfessionalLoginCode()
                || ! hash_equals($this->stamp($user), $this->stamp($current))) {
                return 'expired';
            }

            if (! $current->hasVerifiedEmail() && $current->markEmailAsVerified()) {
                event(new Verified($current));
            }

            return $current;
        }, 3);
    }

    private function webChallengeId(Request $request): ?string
    {
        return $request->session()->get(self::PENDING.'.id');
    }
}
