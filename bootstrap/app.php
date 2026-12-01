<?php
error_reporting(E_ALL & ~E_DEPRECATED);

use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request): string {
            if ($request->is('admin') || $request->is('admin/*')) {
                return '/admin/login';
            }

            if ($request->is('partner') || $request->is('partner/*')) {
                return '/partner/login';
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
        ]);
        $middleware->alias([
            'role'       => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'app.role' => \App\Http\Middleware\EnsureUserHasAppRole::class,
            'verified.client-sensitive' => \App\Http\Middleware\EnsureVerifiedForSensitiveClientActions::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(function (\Illuminate\Http\Request $request) {
            return $request->is('api/*') || $request->expectsJson();
        });
    })->create();
