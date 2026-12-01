<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Services\ClientRegistrationService;
use App\Services\ReferralService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    private const ALLOWED_PLANS = ['starter', 'pro'];

    public function __construct(
        private readonly ClientRegistrationService $clientRegistrationService,
        private readonly ReferralService $referralService,
    ) {}

    /**
     * Display the registration view.
     */
    public function create(Request $request): View
    {
        $plan = in_array($request->query('plan'), self::ALLOWED_PLANS, true)
            ? $request->query('plan')
            : 'starter';
        $referralSponsor = $this->referralService->findSponsorByCode($request->query('ref'));

        session(['intended_plan' => $plan]);
        session([
            'intended_referral_code' => $referralSponsor?->referral_code,
        ]);

        return view('auth.register', [
            'plan' => $plan,
            'loginRoute' => 'client.login',
            'registerActionRoute' => 'client.register.store',
            'referralSponsor' => $referralSponsor,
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
        $plan = session()->pull('intended_plan', 'starter');
        $referralCode = session()->pull('intended_referral_code');

        $user = $this->clientRegistrationService->register($validated, $plan, $referralCode);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false))
            ->with('welcome_plan', $plan);
    }
}
