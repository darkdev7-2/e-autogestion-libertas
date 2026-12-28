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

        if ($user->hasVerifiedContact()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        if ($user->usesPhoneAccess()) {
            return view('auth.phone-access', ['confirm' => false, 'signedIn' => true]);
        }
        if ($user->hasAppRole('client')) {
            return view('auth.client-verify-email', ['verificationEmail' => $user->email]);
        }

        $blockedActions = match (true) {
            $user->hasAppRole('partner') => [
                __('Accéder à vos dossiers attribués'),
                __('Émettre un devis'),
                __('Clôturer une prestation'),
            ],
            default => [
                __('Accéder à votre espace sécurisé'),
            ],
        };

        return view('auth.verify-email', [
            'verificationEmail' => $user->email,
            'blockedActions' => $blockedActions,
            'canBrowseWithoutVerification' => false,
        ]);
    }
}
