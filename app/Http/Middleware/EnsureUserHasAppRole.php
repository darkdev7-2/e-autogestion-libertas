<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasAppRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();
        $expectedRoles = $this->normalizeRoles($roles);

        if (! $user instanceof User || $expectedRoles === []) {
            abort(403);
        }

        if (! $user->hasAnyAppRole($expectedRoles)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                abort(403);
            }

            if ($request->routeIs('admin.*') || $request->is('admin') || $request->is('admin/*')) {
                abort(403);
            }

            return redirect()->to(route($user->dashboardRouteName(), absolute: false));
        }

        // Répare au passage les comptes historiques dont le rôle Spatie
        // n'est plus aligné avec la source de vérité applicative.
        $user->syncAppRole();

        return $next($request);
    }

    /**
     * @param  array<int, string>  $roles
     * @return list<string>
     */
    private function normalizeRoles(array $roles): array
    {
        $normalized = [];

        foreach ($roles as $roleGroup) {
            foreach (preg_split('/[|,]/', (string) $roleGroup) ?: [] as $role) {
                $role = User::normalizeRoleName($role);

                if ($role !== '') {
                    $normalized[] = $role;
                }
            }
        }

        return array_values(array_unique($normalized));
    }
}
