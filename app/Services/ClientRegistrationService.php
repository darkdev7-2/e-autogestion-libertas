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
    ) {}

    /**
     * @param array{name: string, email: string, phone: string, password: string} $validated
     */
    public function register(array $validated, string $plan, ?string $referralCode = null): User
    {
        return DB::transaction(function () use ($validated, $plan, $referralCode): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'role' => 'client',
                'status' => 'active',
            ]);

            $this->subscriptionService->activateForUser($user, $plan, 'registration');
            $this->referralService->createPendingForNewUser($user, $referralCode);

            return $user;
        });
    }
}
