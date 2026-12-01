<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $availableLocales = config('app.available_locales', ['fr', 'en']);
        $defaultLocale = config('app.locale', 'fr');
        $sessionLocale = Session::get('locale');

        $locale = is_string($sessionLocale) && in_array($sessionLocale, $availableLocales, true)
            ? $sessionLocale
            : $defaultLocale;

        App::setLocale($locale);
        $request->setLocale($locale);

        return $next($request);
    }
}
