<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Auth\ClientBrowserVerification;
use App\Services\Auth\ProfessionalLoginVerification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly ClientBrowserVerification $clientBrowser,
        private readonly ProfessionalLoginVerification $professionalLogin,
    ) {}

    public function createClient(): View
    {
        return view('auth.client-login');
    }

    public function createPartner(): View
    {
        return view('auth.login', $this->partnerLoginViewData());
    }

    public function createAdmin(): View
    {
        return view('auth.admin-login');
    }

    public function createCommercial(): View
    {
        return view('auth.login', [
            'loginActionRoute' => 'commercial.login.store',
            'forgotPasswordRoute' => 'commercial.password.request',
            'showRegistrationPrompt' => false,
            'formHeading' => __('commercial.login'),
            'formIntro' => __('commercial.login_description'),
        ]);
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

    public function storeCommercial(LoginRequest $request): RedirectResponse
    {
        return $this->storeForSpace($request);
    }

    private function storeForSpace(LoginRequest $request): RedirectResponse
    {
        $this->clientBrowser->clear($request);
        $this->professionalLogin->clearWeb($request);
        $user = $request->authenticate();

        if (! $user->hasRecognizedDashboardRole()) {
            throw ValidationException::withMessages([
                'email' => __('Votre compte n’est rattaché à aucun espace autorisé. Contactez le support.'),
            ]);
        }

        if ($user->requiresProfessionalLoginCode()) {
            $loginRoute = $request->route('auth_space') === 'admin' ? 'admin.login' : $this->professionalLogin->loginRoute($user);

            return $this->professionalChallengeResponse($request, $this->professionalLogin->beginWeb($request, $user, $loginRoute));
        }

        if ($this->clientBrowser->appliesTo($user) && ! $this->clientBrowser->recognizes($request, $user)) {
            return $this->startClientChallenge($request, $user);
        }

        return $this->completeLogin($request, $user, $request->boolean('remember')
            && ($user->primaryRole() !== 'client' || $user->hasVerifiedContact()));
    }

    public function startClientChallenge(Request $request, User $user): RedirectResponse
    {
        if ($user->usesPhoneAccess() && ! config('auth.client_sms_login')) {
            return redirect()->route('client.login')->withErrors(['email' => __('client_phone.email_required')]);
        }

        return $this->clientChallengeResponse($request, $this->clientBrowser->begin($request, $user));
    }

    public function showProfessionalChallenge(Request $request): View|RedirectResponse
    {
        $user = $this->professionalLogin->pendingWebUser($request);
        if ($user === null) {
            return $this->professionalChallengeResponse($request, 'expired');
        }

        return view('auth.professional-login-verification', [
            'email' => $this->maskedEmail($user),
            'loginRoute' => $this->professionalLogin->pendingLoginRoute($request),
        ]);
    }

    public function resendProfessionalChallenge(Request $request): RedirectResponse
    {
        return $this->professionalChallengeResponse($request, $this->professionalLogin->sendWeb($request));
    }

    public function verifyProfessionalChallenge(Request $request): RedirectResponse
    {
        $code = $request->input('code');
        $user = $this->professionalLogin->verifyWeb($request, is_string($code) ? $code : '');
        if (is_string($user)) {
            return $this->professionalChallengeResponse($request, $user);
        }

        $this->professionalLogin->clearWeb($request);
        $request->session()->forget('url.intended');
        $response = $this->completeLogin($request, $user, false);
        $request->session()->put(ProfessionalLoginVerification::VERIFIED, $this->professionalLogin->stamp($user));

        return $response;
    }

    private function professionalChallengeResponse(Request $request, string $status): RedirectResponse
    {
        if ($status === 'expired') {
            $route = $this->professionalLogin->pendingLoginRoute($request);
            $this->professionalLogin->clearWeb($request);

            return redirect()->route($route)->with('status', __('client_login_code.expired'));
        }

        $response = redirect()->route('admin.mfa.show');

        return $status === 'sent'
            ? $response->with('status', __('client_login_code.sent'))
            : $response->withErrors(['code' => __('client_login_code.'.$status)]);
    }

    public function showClientChallenge(Request $request): View|RedirectResponse
    {
        $client = $this->clientBrowser->pendingClient($request);
        if ($client === null) {
            return $this->clientChallengeResponse($request, 'expired');
        }

        return view('auth.client-browser-verification', [
            'sms' => $client->usesPhoneAccess(),
            'destination' => $client->usesPhoneAccess() ? '••••'.substr($client->phone, -4) : $this->maskedEmail($client),
        ]);
    }

    public function resendClientChallenge(Request $request): RedirectResponse
    {
        return $this->clientChallengeResponse($request, $this->clientBrowser->send($request));
    }

    public function verifyClientChallenge(Request $request): RedirectResponse
    {
        $code = $request->input('code');
        $result = $this->clientBrowser->confirm($request, is_string($code) ? $code : '');
        if (is_string($result)) {
            return $this->clientChallengeResponse($request, $result);
        }

        $trust = $request->boolean('trust_browser');
        $response = $this->completeLogin($request, $result['client'], $trust && $result['remember']);

        return $trust ? $response->withCookie($this->clientBrowser->trustedCookie($request, $result['client'])) : $response;
    }

    private function clientChallengeResponse(Request $request, string $status): RedirectResponse
    {
        if ($status === 'expired') {
            $this->clientBrowser->clear($request);

            return redirect()->route('client.login')->with('status', __('client_login_code.expired'));
        }

        $response = redirect()->route('client.login.challenge');

        return $status === 'sent'
            ? $response->with('status', __($this->clientBrowser->pendingClient($request)?->usesPhoneAccess()
                ? 'client_login_code.sms_sent' : 'client_login_code.sent'))
            : $response->withErrors(['code' => __('client_login_code.'.$status)]);
    }

    private function completeLogin(Request $request, User $user, bool $remember): RedirectResponse
    {
        if ($user->primaryRole() === 'client' && ! $user->hasVerifiedContact()) {
            $request->session()->put(ClientBrowserVerification::VERIFICATION_ONLY, $user->getKey());
        }

        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();

        return $this->resumeEmailVerification($request, $user)
            ?? redirect()->route($user->dashboardRouteName());
    }

    private function maskedEmail(User $user): string
    {
        return Str::mask(Str::beforeLast($user->email, '@'), '*', 1).'@'.Str::afterLast($user->email, '@');
    }

    private function resumeEmailVerification(Request $request, User $user): ?RedirectResponse
    {
        $destination = $request->session()->get('url.intended');
        $path = is_string($destination) ? parse_url($destination, PHP_URL_PATH) : null;

        if (! is_string($path) || ! preg_match('~\A/verify-email/[^/]+/[^/]+\z~', $path)) {
            return null;
        }

        $request->session()->forget('url.intended');

        if ($user->usesPhoneAccess()) {
            return null;
        }
        $accountPath = route('verification.verify', [
            'id' => $user->getKey(),
            'hash' => sha1((string) $user->getEmailForVerification()),
        ], absolute: false);
        $verificationRequest = Request::create($destination);

        if ($path !== $accountPath || $verificationRequest->getSchemeAndHttpHost() !== $request->getSchemeAndHttpHost()
            || ! URL::hasValidSignature($verificationRequest)) {
            return null;
        }

        return redirect()->to($destination);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $redirectRoute = $user instanceof User ? $this->professionalLogin->loginRoute($user) : 'client.login';

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route($redirectRoute);
    }

    /**
     * @return array<string, mixed>
     */
    private function partnerLoginViewData(): array
    {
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
}
