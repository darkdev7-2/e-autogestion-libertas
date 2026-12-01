<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        $user = $request->user();

        $blockedActions = match (true) {
            $user->hasAppRole('client') => [
                __('Ajouter un véhicule'),
                __('Ajouter un document'),
                __('Payer un abonnement'),
            ],
            $user->hasAppRole('partner') => [
                __('Accéder à vos dossiers attribués'),
                __('Émettre un devis'),
                __('Clôturer une prestation'),
            ],
            default => [
                __('Accéder à votre espace sécurisé'),
            ],
        };

        return $request->user()->hasVerifiedEmail()
                    ? redirect()->intended(route('dashboard', absolute: false))
                    : view('auth.verify-email', [
                        'verificationEmail' => $user->email,
                        'blockedActions' => $blockedActions,
                        'canBrowseWithoutVerification' => $user->hasAppRole('client'),
                    ]);
    }
}
