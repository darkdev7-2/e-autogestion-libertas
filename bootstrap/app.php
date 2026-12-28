<?php
error_reporting(E_ALL & ~E_DEPRECATED);

use App\Models\User;
use App\Support\SessionRecovery;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->prepend(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request): string {
            if ($request->is('admin') || $request->is('admin/*')) {
                return '/admin/login';
            }

            if ($request->is('partner') || $request->is('partner/*')) {
                return '/partner/login';
            }

            if ($request->is('commercial', 'commercial/*')) {
                return '/commercial/login';
            }

            return '/client/login';
        });
        $middleware->redirectUsersTo(function (\Illuminate\Http\Request $request): string {
            $user = $request->user();

            if ($user instanceof User) {
                return route($user->dashboardRouteName(), absolute: false);
            }

            return '/client/login';
        });

        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\RequireRecognizedClientBrowser::class,
            \App\Http\Middleware\RequireProfessionalLoginCode::class,
            \App\Http\Middleware\RestrictCommercialAccount::class,
        ]);
        $middleware->alias([
            'role'       => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'app.role' => \App\Http\Middleware\EnsureUserHasAppRole::class,
            'active.account' => \App\Http\Middleware\EnsureActiveAccount::class,
            'verified.client-sensitive' => \App\Http\Middleware\EnsureVerifiedForSensitiveClientActions::class,
            'verified' => \App\Http\Middleware\EnsureVerifiedContact::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash([
            'code',
            'challenge',
            ...\App\Services\Gateways\FedaPayConfiguration::SECRET_INPUTS,
            ...\App\Services\Notification\MessagingConfiguration::SECRET_INPUTS,
        ]);
        $exceptions->shouldRenderJsonWhen(function (\Illuminate\Http\Request $request) {
            return $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->render(function (HttpException $exception, Request $request) {
            if ($exception->getStatusCode() === 419 && ! $request->is('api/*') && ! $request->expectsJson()) {
                return app(SessionRecovery::class)->respond($request);
            }
        });
    })->create();
