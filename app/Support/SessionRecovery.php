<?php

namespace App\Support;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SessionRecovery
{
    public function respond(Request $request): Response
    {
        // CSRF validation can stop the request before the regular locale middleware runs.
        return app(SetLocale::class)->handle($request, $this->render(...));
    }

    public static function loginRoute(Request $request): string
    {
        if ($user = $request->user()) {
            return match ($user->dashboardRouteName()) {
                'admin.dashboard' => 'admin.login',
                'partner.dashboard' => 'partner.login',
                'commercial.dashboard' => 'commercial.login',
                default => 'client.login',
            };
        }

        $space = $request->segment(1);

        if ($request->routeIs('logout')) {
            $origin = $request->getSchemeAndHttpHost().'/';
            $referer = $request->headers->get('referer', '');
            $space = str_starts_with($referer, $origin)
                ? Str::of($referer)->after($origin)->before('?')->before('/')->toString()
                : null;
        }

        return match ($space) {
            'admin' => 'admin.login',
            'partner' => 'partner.login',
            'commercial' => 'commercial.login',
            default => 'client.login',
        };
    }

    private function render(Request $request): Response
    {
        $headers = ['Cache-Control' => 'no-store'];
        $user = $request->user();
        $loginRoute = self::loginRoute($request);

        if ($request->routeIs('logout') && ! $user) {
            return redirect()->route($loginRoute, status: 303, headers: $headers);
        }

        $formUrl = match ($request->route()?->getName()) {
            'public.contact.submit' => route('public.contact', absolute: false).'#formulaire-contact',
            'public.technical-visit.submit' => route('public.technical-visit', absolute: false),
            'public.technical-visit.dossier.payment.store' => route('public.technical-visit.dossier.payment', [
                'token' => $request->route('token'),
            ], absolute: false),
            'client.register.store' => route('client.register', absolute: false),
            default => null,
        };

        $recoveryUrl = $formUrl ?? route($user ? $user->dashboardRouteName() : $loginRoute, absolute: false);
        $action = match (true) {
            $formUrl !== null => __('session_recovery.reopen'),
            $user !== null => __('session_recovery.dashboard'),
            default => __('session_recovery.sign_in'),
        };

        return response()->view('errors.419', compact('recoveryUrl', 'action'), 419, $headers);
    }
}
