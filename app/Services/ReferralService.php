<?php

namespace App\Services;

use App\Models\Parrainage;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
        $query = $this->adminQuery($filters)->with(['parrain.activeSubscription', 'filleul']);

        if (!empty($filters['status'])) {
            $query->where('statut', $filters['status']);
        } else {
            $query->orderByRaw('CASE WHEN statut = ? THEN 0 ELSE 1 END', ['pending']);
        }

        return $query->latest()->orderByDesc('id')->paginate(config('libertas.admin_list_per_page'))->withQueryString();
    }

    public function statusCountsForAdmin(array $filters): array
    {
        $counts = $this->adminQuery($filters)->toBase()
            ->select('statut')->selectRaw('COUNT(*) AS total')->groupBy('statut')->pluck('total', 'statut');

        return [
            'pending' => (int) $counts->get('pending', 0),
            'validated' => (int) $counts->get('validated', 0),
            'rejected' => (int) $counts->get('rejected', 0),
            'total' => (int) $counts->sum(),
        ];
    }

    public function pendingRewardPreviews(iterable $sponsorships): array
    {
        $previews = [];
        $byPlan = [];

        foreach ($sponsorships as $sponsorship) {
            if ($sponsorship->statut !== 'pending' || !$sponsorship->parrain) {
                continue;
            }

            $subscription = $sponsorship->parrain->activeSubscription;
            $planCode = $subscription?->isActive() ? $subscription->plan : 'starter';
            $previews[$sponsorship->id] = $byPlan[$planCode] ??= $this->subscriptionService->referralRewardSnapshotForPlan($planCode);
        }

        return $previews;
    }

    private function adminQuery(array $filters): Builder
    {
        $query = Parrainage::query();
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

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query;
    }

    public function validate(Parrainage $parrainage): void
    {
        DB::transaction(function () use ($parrainage): void {
            $parrainage = Parrainage::query()->lockForUpdate()->findOrFail($parrainage->id);
            if ($parrainage->statut === 'validated') {
                return;
            }
            if ($parrainage->statut !== 'pending') {
                throw ValidationException::withMessages(['parrainage' => __('admin_referrals.already_processed')]);
            }

            $parrainage->loadMissing('parrain');
            if (!$parrainage->parrain) {
                throw ValidationException::withMessages(['parrainage' => __('admin_referrals.sponsor_unavailable')]);
            }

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
        }, 3);
    }

    public function reject(Parrainage $parrainage): void
    {
        $changed = Parrainage::query()->whereKey($parrainage->id)->where('statut', 'pending')->update(['statut' => 'rejected']);
        if (!$changed) {
            throw ValidationException::withMessages(['parrainage' => __('admin_referrals.already_processed')]);
        }
    }
}
