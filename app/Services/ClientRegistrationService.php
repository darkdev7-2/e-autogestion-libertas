<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ClientRegistrationService
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        private readonly ReferralService $referralService,
        private readonly CommercialAttributionService $commercialAttributionService,
    ) {}

    /**
     * @param array{name: string, email: ?string, phone: string, password: string, commercial_code?: string|null} $validated
     */
    public function register(array $validated, string $plan, ?string $referralCode = null, bool $fromCommercialLink = false): User
    {
        return DB::transaction(function () use ($validated, $plan, $referralCode, $fromCommercialLink): User {
            if ($plan === 'pro' && ! $this->subscriptionService->salesEnabledInTransaction()) {
                $plan = 'starter';
            }

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'role' => 'client',
                'status' => 'active',
            ]);

            $subscription = $this->subscriptionService->activateForUser($user, $plan, 'registration');
            $user->setRelation('activeSubscription', $subscription);
            $this->referralService->createPendingForNewUser($user, $referralCode);
            if (isset($validated['commercial_code'])) {
                $this->commercialAttributionService->attributeRegistration($user, $validated['commercial_code'], $fromCommercialLink);
            }

            return $user;
        });
    }
}
