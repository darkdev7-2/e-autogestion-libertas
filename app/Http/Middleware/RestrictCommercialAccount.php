<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictCommercialAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ($user->isCommercialUser() || ($request->is('api/*') && $user->hasAppRole('commercial')))) {
            $allowed = $request->routeIs(
                'commercial.*', 'dashboard', 'home', 'public.*', 'locale.switch', 'logout',
                'profile.edit', 'profile.update', 'password.update', 'verification.*',
            )
                || $request->is('api/v1/auth/logout');
            abort_unless($allowed, 403);
        }

        return $next($request);
    }
}
