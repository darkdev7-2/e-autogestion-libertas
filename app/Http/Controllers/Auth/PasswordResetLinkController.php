<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PasswordResetLinkRequest;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(Request $request): View
    {
        $space = $this->resolveAuthSpace($request);

        return view('auth.forgot-password', [
            'authSpace' => $space,
            'loginRoute' => match ($space) {
                'admin' => 'admin.login',
                'partner' => 'partner.login',
                default => 'client.login',
            },
            'submitRoute' => match ($space) {
                'admin' => 'admin.password.email',
                'partner' => 'partner.password.email',
                default => 'client.password.email',
            },
            'pageTitle' => match ($space) {
                'admin' => __('Réinitialisation administrateur'),
                'partner' => __('Réinitialisation partenaire'),
                default => __('Mot de passe oublié ?'),
            },
            'pageIntro' => match ($space) {
                'admin' => __('Indiquez votre adresse email professionnelle pour recevoir un lien de réinitialisation du back-office.'),
                'partner' => __('Indiquez votre adresse email partenaire pour recevoir un lien de réinitialisation.'),
                default => __('Indiquez votre adresse email et nous vous enverrons un lien de réinitialisation.'),
            },
        ]);
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(PasswordResetLinkRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            ['email' => $validated['email']]
        );

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput(['email' => $validated['email']])
                        ->withErrors(['email' => __($status)]);
    }

    private function resolveAuthSpace(Request $request): string
    {
        return match ($request->route('auth_space')) {
            'admin' => 'admin',
            'partner' => 'partner',
            default => 'client',
        };
    }
}
