<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Services\ClientRegistrationService;
use App\Services\ReferralService;
use App\Services\SubscriptionService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RegisteredUserController extends Controller
{
    private const ALLOWED_PLANS = ['starter', 'pro'];

    public function __construct(
        private readonly ClientRegistrationService $clientRegistrationService,
        private readonly ReferralService $referralService,
        private readonly SubscriptionService $subscriptions,
        private readonly AuthenticatedSessionController $sessions,
    ) {}

    /**
     * Display the registration view.
     */
    public function create(Request $request): View
    {
        $plan = $this->subscriptions->salesEnabled() ? $this->signupPlan($request->query('plan')) : 'starter';
        $referralSponsor = $this->referralService->findSponsorByCode($request->query('ref'));
        $commercial = $request->query('commercial');
        $commercialCode = is_string($commercial) ? Str::upper(trim($commercial)) : null;
        $commercialCode = preg_match('/\ALIB-[A-Z0-9]{8}\z/', $commercialCode ?? '') ? $commercialCode : null;

        session(['intended_plan' => $plan]);
        session([
            'intended_referral_code' => $referralSponsor?->referral_code,
            'intended_commercial_code' => $commercialCode,
        ]);

        return view('auth.register', [
            'plan' => $plan,
            'loginRoute' => 'client.login',
            'registerActionRoute' => 'client.register.store',
            'referralSponsor' => $referralSponsor,
            'commercialCode' => $commercialCode,
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(RegisterUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $plan = $this->signupPlan(session('intended_plan'));
        $referralCode = session('intended_referral_code');
        $fromCommercialLink = isset($validated['commercial_code'])
            && $validated['commercial_code'] === session('intended_commercial_code');

        $user = $this->clientRegistrationService->register($validated, $plan, $referralCode, $fromCommercialLink);
        session()->forget(['intended_plan', 'intended_referral_code', 'intended_commercial_code']);

        if ($user->usesPhoneAccess()) {
            return $this->sessions->startClientChallenge($request, $user);
        }

        Auth::login($user);

        try {
            event(new Registered($user));
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Email verification delivery failed after registration.', [
                'user_id' => $user->id,
                'exception_type' => $exception::class,
            ]);

            return redirect()->route('verification.notice')
                ->with('warning', __('client_portal.verify_delivery_failed'));
        }

        return redirect(route('dashboard', absolute: false))
            ->with('welcome_plan', $user->activeSubscription->plan);
    }

    private function signupPlan(mixed $requested): string
    {
        return in_array($requested, self::ALLOWED_PLANS, true) ? $requested : 'starter';
    }
}
