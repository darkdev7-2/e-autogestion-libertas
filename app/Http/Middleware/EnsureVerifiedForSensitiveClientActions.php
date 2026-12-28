<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVerifiedForSensitiveClientActions
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->hasAppRole('client') && ! $user->hasVerifiedContact()) {
            return redirect()
                ->route('verification.notice')
                ->with('warning', __('Validez votre adresse email avant d’ajouter un véhicule, un document ou de payer un abonnement.'));
        }

        return $next($request);
    }
}
