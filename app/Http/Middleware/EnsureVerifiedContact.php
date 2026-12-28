<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;

class EnsureVerifiedContact extends EnsureEmailIsVerified
{
    public function handle($request, Closure $next, $redirectToRoute = null)
    {
        $user = $request->user();
        if ($user instanceof User && $user->usesPhoneAccess() && $user->hasVerifiedContact()) {
            return $next($request);
        }

        return parent::handle($request, $next, $redirectToRoute);
    }
}
