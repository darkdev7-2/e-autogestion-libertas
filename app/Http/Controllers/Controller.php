<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

abstract class Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests, \Illuminate\Foundation\Bus\DispatchesJobs, \Illuminate\Foundation\Validation\ValidatesRequests;

    protected function respondToAdminEdit(Request $request, RedirectResponse $redirect): RedirectResponse|Response
    {
        if ($request->header('X-Admin-Edit') === '1' && $request->wantsJson() && $request->user()?->isBackofficeUser()) {
            return response()->noContent();
        }

        return $redirect;
    }

    protected function redirectFromAdminList(Request $request, string $indexRoute, array $filters = []): ?RedirectResponse
    {
        if (! $request->routeIs('admin.*') || ! $request->boolean('from_list')) {
            return null;
        }

        return redirect()->route($indexRoute, array_filter($request->only([...$filters, 'page']), 'is_scalar'));
    }
}
