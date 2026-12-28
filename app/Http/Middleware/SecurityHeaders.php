<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $challenge = $request->is('admin/two-factor', 'admin/two-factor/*');
        $csp = "object-src 'none'; base-uri 'self'; frame-ancestors 'none'";

        if ($challenge && $response->isSuccessful()) {
            $csp .= "; default-src 'self'; img-src 'self' data:; form-action 'self'";
        }

        $response->headers->set('Content-Security-Policy', $csp, false);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', $challenge ? 'no-referrer' : 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if ($challenge || $request->is('api/v1/auth/login', 'client/verification-connexion', 'client/verification-connexion/*')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
