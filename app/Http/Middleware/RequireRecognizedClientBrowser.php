<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\ClientBrowserVerification;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireRecognizedClientBrowser
{
    public function __construct(private readonly ClientBrowserVerification $clientBrowser) {}

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $client = $guard->user();

        if (! $client instanceof User || $client->primaryRole() !== 'client') {
            return $next($request);
        }

        $verificationOnly = $request->session()->get(ClientBrowserVerification::VERIFICATION_ONLY) === $client->getKey();

        if (($guard->viaRemember() && ! $this->clientBrowser->recognizes($request, $client))
            || ($client->usesPhoneAccess() && ! $client->hasVerifiedContact())
            || ($verificationOnly && $client->hasVerifiedContact())) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if (in_array('auth', $request->route()?->gatherMiddleware() ?? [], true)) {
                abort_if($request->expectsJson(), 401);

                return redirect()->guest(route('client.login'));
            }

            return $next($request);
        }

        if ($verificationOnly && ! $request->routeIs('verification.*', 'logout', 'locale.switch')) {
            abort_if($request->expectsJson(), 403);

            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
