<?php

namespace App\Services;

use App\Models\Parrainage;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ReferralService
{
    public function __construct(private readonly SubscriptionService $subscriptionService) {}

    public function findSponsorByCode(?string $referralCode): ?User
    {
        $code = trim((string) $referralCode);

        if ($code === '') {
            return null;
        }

        return User::query()
            ->where('referral_code', $code)
            ->first();
    }

    public function ensureReferralCode(User $user): User
    {
        if ($user->referral_code) {
            return $user;
        }

        $user->forceFill([
            'referral_code' => User::generateUniqueReferralCode(),
        ])->saveQuietly();

        return $user->refresh();
    }

    public function createPendingForNewUser(User $user, ?string $referralCode): ?Parrainage
    {
        $sponsor = $this->findSponsorByCode($referralCode);

        if (!$sponsor instanceof User || $sponsor->id === $user->id) {
            return null;
        }

        return Parrainage::query()->firstOrCreate(
            ['filleul_id' => $user->id],
            [
                'parrain_id' => $sponsor->id,
                'code_parrainage' => $sponsor->referral_code,
                'statut' => 'pending',
                'reward_awarded' => false,
            ]
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getClientReferralDashboard(User $user): array
    {
        $user = $this->ensureReferralCode($user);

        $sponsorships = $user->sponsorships()
            ->with('filleul')
            ->latest()
            ->paginate(10);

        return [
            'user' => $user,
            'sponsorships' => $sponsorships,
            'totalReferrals' => $user->sponsorships()->count(),
            'validatedReferrals' => $user->sponsorships()->where('statut', 'validated')->count(),
            'pendingReferrals' => $user->sponsorships()->where('statut', 'pending')->count(),
        ];
    }

    public function paginateForAdmin(array $filters): LengthAwarePaginator
    {
        $query = Parrainage::query()->with(['parrain', 'filleul']);

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->whereHas('parrain', function ($userQuery) use ($search): void {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })->orWhereHas('filleul', function ($userQuery) use ($search): void {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })->orWhere('code_parrainage', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->where('statut', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query->latest()->paginate(20)->withQueryString();
    }

    public function validate(Parrainage $parrainage): void
    {
        if ($parrainage->statut === 'validated') {
            return;
        }

        DB::transaction(function () use ($parrainage): void {
            $parrainage->loadMissing('parrain');

            $rewardSnapshot = $this->subscriptionService->rewardSnapshotForUser($parrainage->parrain);
            $rewards = $rewardSnapshot['rewards'] ?? [];

            $parrainage->update([
                'statut' => 'validated',
                'date_validation' => now(),
                'reward_awarded' => $rewards !== [],
                'reward_snapshot' => $rewardSnapshot,
                'reward_granted_at' => $rewards !== [] ? now() : null,
            ]);

            if ($rewards !== []) {
                $this->subscriptionService->grantReferralRewardsForUser(
                    $parrainage->parrain,
                    $rewards,
                    $parrainage->id,
                );
            }
        });
    }

    public function reject(Parrainage $parrainage): void
    {
        $parrainage->update([
            'statut' => 'rejected',
        ]);
    }
}
