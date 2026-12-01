<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function createClient(): View
    {
        return view('auth.login', $this->loginViewData('client'));
    }

    public function createPartner(): View
    {
        return view('auth.login', $this->loginViewData('partner'));
    }

    public function createAdmin(): View
    {
        return view('auth.login', $this->loginViewData('admin'));
    }

    public function storeClient(LoginRequest $request): RedirectResponse
    {
        return $this->storeForSpace($request);
    }

    public function storePartner(LoginRequest $request): RedirectResponse
    {
        return $this->storeForSpace($request);
    }

    public function storeAdmin(LoginRequest $request): RedirectResponse
    {
        return $this->storeForSpace($request);
    }

    private function storeForSpace(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();

        if (! $user->hasRecognizedDashboardRole()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => __('Votre compte n’est rattaché à aucun espace autorisé. Contactez le support.'),
            ]);
        }

        return redirect()->route($user->dashboardRouteName());
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $redirectRoute = 'client.login';

        if ($user instanceof User) {
            $redirectRoute = $user->isBackofficeUser()
                ? 'admin.login'
                : ($user->isPartnerUser() ? 'partner.login' : 'client.login');
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route($redirectRoute);
    }

    /**
     * @return array<string, mixed>
     */
    private function loginViewData(string $space): array
    {
        if ($space === 'admin') {
            return [
                'authSpace' => 'admin',
                'loginActionRoute' => 'admin.login.store',
                'forgotPasswordRoute' => 'admin.password.request',
                'registerRoute' => 'client.register',
                'showRegistrationPrompt' => false,
                'formHeading' => __('Connexion administration'),
                'formIntro' => __('Accédez au back-office pour piloter les clients, documents, rappels et paiements.'),
                'showcaseKicker' => __('Accès back-office'),
                'showcaseTitle' => __('Pilotez vos dossiers et échéances en temps réel.'),
                'showcaseText' => __('Centralisez le suivi des clients, documents, rappels et tickets dans un espace d’administration unique.'),
                'mockupHeading' => __('Vue d’ensemble'),
                'mockupPill' => __('Aujourd’hui'),
                'mockupItems' => [
                    ['label' => __('Clients actifs'), 'value' => '128'],
                    ['label' => __('Échéances critiques'), 'value' => '12'],
                    ['label' => __('Tickets ouverts'), 'value' => '5'],
                ],
                'floatingPrimaryValue' => '36',
                'floatingPrimaryLabel' => __('Rappels du jour'),
                'floatingSecondaryLabel' => __('Paiements suivis'),
            ];
        }

        if ($space === 'partner') {
            return [
                'authSpace' => 'partner',
                'loginActionRoute' => 'partner.login.store',
                'forgotPasswordRoute' => 'partner.password.request',
                'registerRoute' => 'client.register',
                'showRegistrationPrompt' => false,
                'formHeading' => __('Connexion partenaire'),
                'formIntro' => __('Accédez à votre espace partenaire pour suivre les demandes, devis et interventions qui vous sont confiés.'),
                'showcaseKicker' => __('Espace partenaire'),
                'showcaseTitle' => __('Suivez vos demandes et répondez sans perdre le fil.'),
                'showcaseText' => __('Retrouvez les dossiers assignés, vos devis en attente et les actions à effectuer depuis un espace dédié aux partenaires.'),
                'mockupHeading' => __('Dossiers partenaires'),
                'mockupPill' => __('À traiter'),
                'mockupItems' => [
                    ['label' => __('Demandes reçues'), 'value' => '18'],
                    ['label' => __('Devis en attente'), 'value' => '4'],
                    ['label' => __('Interventions à clôturer'), 'value' => '2'],
                ],
                'floatingPrimaryValue' => '6',
                'floatingPrimaryLabel' => __('Actions du jour'),
                'floatingSecondaryLabel' => __('Dossiers assignés'),
            ];
        }

        return [
            'authSpace' => 'client',
            'loginActionRoute' => 'client.login.store',
            'forgotPasswordRoute' => 'client.password.request',
            'registerRoute' => 'client.register',
            'showRegistrationPrompt' => true,
            'formHeading' => __('Connexion'),
            'formIntro' => __('Connectez-vous pour suivre vos documents, échéances et paiements.'),
            'showcaseKicker' => __('Plateforme AutoSûr'),
            'showcaseTitle' => __('Gardez vos véhicules en règle, sans stress.'),
            'showcaseText' => __('Centralisez assurances, visites techniques et TVM dans un espace unique, avec des rappels automatiques avant chaque échéance.'),
            'mockupHeading' => __('Suivi des échéances'),
            'mockupPill' => __('Cette semaine'),
            'mockupItems' => [
                ['label' => __('Assurance'), 'value' => __('Dans 7 jours')],
                ['label' => __('Visite technique'), 'value' => __('Dans 21 jours')],
                ['label' => __('TVM'), 'value' => __('Valide')],
            ],
            'floatingPrimaryValue' => '24',
            'floatingPrimaryLabel' => __('Documents conformes'),
            'floatingSecondaryLabel' => __('Alertes automatiques'),
        ];
    }
}
