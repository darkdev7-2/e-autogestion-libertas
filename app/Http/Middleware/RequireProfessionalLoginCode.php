<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\ProfessionalLoginVerification;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class RequireProfessionalLoginCode
{
    public function __construct(private readonly ProfessionalLoginVerification $verification) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->requiresProfessionalLoginCode() || $request->routeIs('logout')) {
            return $next($request);
        }

        abort_unless($user->isActive(), 403);

        if ($this->passedChallenge($user, $request)) {
            return $next($request);
        }

        if ($request->is('api/*')) {
            return $this->challengeRequired();
        }

        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? $this->challengeRequired()
            : redirect()->route($this->verification->loginRoute($user));
    }

    private function passedChallenge(User $user, Request $request): bool
    {
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            return is_array($token->abilities) && in_array($this->verification->tokenAbility($user), $token->abilities, true);
        }

        $stamp = $request->hasSession() ? $request->session()->get(ProfessionalLoginVerification::VERIFIED) : null;

        return is_string($stamp) && hash_equals($this->verification->stamp($user), $stamp);
    }

    private function challengeRequired(): Response
    {
        return response()->json(['message' => __('client_login_code.session_required'), 'code' => 'mfa_required'], 403);
    }
}
