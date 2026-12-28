<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionPlanBenefit;
use App\Models\SubscriptionRewardGrant;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class SubscriptionService
{
    private const SALES_ENABLED_SETTING = 'subscriptions.sales_enabled';

    public function salesEnabled(): bool
    {
        return Setting::query()->where('key', self::SALES_ENABLED_SETTING)->value('value') !== '0';
    }

    public function setSalesEnabled(bool $enabled): void
    {
        Setting::set(self::SALES_ENABLED_SETTING, $enabled ? '1' : '0', 'subscriptions', 'boolean');
    }

    public function salesEnabledInTransaction(): bool
    {
        Setting::query()->firstOrCreate(
            ['key' => self::SALES_ENABLED_SETTING],
            ['value' => '1', 'group' => 'subscriptions', 'type' => 'boolean'],
        );

        // A concurrent pause waits for the trial or payment already being created to finish.
        return Setting::query()->where('key', self::SALES_ENABLED_SETTING)->sharedLock()->value('value') !== '0';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function checkoutOffersForUser(User $user): array
    {
        $plans = $this->plans();
        $planContext = $this->effectivePlanContextForUser($user);
        $basePlanCode = $planContext['base_plan_code'];
        $effectivePlanCode = $planContext['effective_plan_code'];
        $activePlanBonus = $planContext['active_plan_bonus'];

        return collect($this->clientOfferDefinitions())
            ->map(function (array $offer, string $planCode) use ($plans, $basePlanCode, $effectivePlanCode, $activePlanBonus): array {
                $plan = $plans[$planCode] ?? ($this->defaultPlans()[$planCode] ?? $this->defaultPlans()['starter']);
                $isBaseCurrent = $basePlanCode === $planCode;
                $isEffectiveCurrent = $effectivePlanCode === $planCode;
                $hasTemporaryAccess = ! $isBaseCurrent && $isEffectiveCurrent;

                return [
                    'code' => $planCode,
                    'label' => $plan['label'],
                    'summary' => $plan['summary'],
                    'benefits' => $plan['benefits'],
                    'price_label' => $offer['price_label'],
                    'vehicle_limit' => $this->vehicleLimitForPlan($planCode),
                    'billing_note' => $offer['billing_note'],
                    'checkout_mode' => $offer['checkout_mode'],
                    'is_base_current' => $isBaseCurrent,
                    'is_effective_current' => $isEffectiveCurrent,
                    'has_temporary_access' => $hasTemporaryAccess,
                    'badge' => $this->checkoutOfferBadge($planCode, $isBaseCurrent, $isEffectiveCurrent),
                    'helper' => $this->checkoutOfferHelper($planCode, $isBaseCurrent, $hasTemporaryAccess, $activePlanBonus),
                    'action_label' => $this->checkoutOfferActionLabel($planCode, $isBaseCurrent, $hasTemporaryAccess),
                    'contact_route' => $offer['checkout_mode'] === 'contact' ? route('public.contact') : null,
                ];
            })
            ->values()
            ->all();
    }

    public function vehicleLimitForPlan(string $code): ?int
    {
        return match ($code) {
            'starter' => (int) config('libertas.starter_included_vehicles'),
            'pro' => (int) config('libertas.pro_included_vehicles'),
            default => null,
        };
    }

    /**
     * @return array{base_plan_code: string, base_plan_label: string, effective_plan_code: string, effective_plan_label: string, effective_plan: array<string, mixed>, active_plan_bonus: array<string, mixed>|null}
     */
    public function effectivePlanContextForUser(User $user): array
    {
        $subscription = $this->ensureCurrentForUser($user);
        $plans = $this->plans();
        $basePlanCode = $subscription->plan;
        $basePlan = $plans[$basePlanCode] ?? $this->defaultPlans()['starter'];

        $activePlanBonus = $this->activeRewardGrantsForUser($user)
            ->filter(function (SubscriptionRewardGrant $grant) use ($plans): bool {
                $planCode = (string) ($grant->metadata['plan_code'] ?? '');

                return $grant->type === 'plan_access' && $planCode !== '' && array_key_exists($planCode, $plans);
            })
            ->sortByDesc(fn (SubscriptionRewardGrant $grant): int => $this->defaultSortOrder((string) $grant->metadata['plan_code']))
            ->map(function (SubscriptionRewardGrant $grant): array {
                return [
                    'label' => $grant->label,
                    'type' => $grant->type,
                    'plan_code' => (string) $grant->metadata['plan_code'],
                    'plan_label' => (string) ($grant->metadata['plan_label'] ?? $this->resolvePlanLabel((string) $grant->metadata['plan_code'])),
                    'expires_at' => $grant->ends_at?->toIso8601String(),
                ];
            })
            ->first();

        $effectivePlanCode = $basePlanCode;

        if (
            is_array($activePlanBonus)
            && $this->defaultSortOrder((string) $activePlanBonus['plan_code']) >= $this->defaultSortOrder($basePlanCode)
        ) {
            $effectivePlanCode = (string) $activePlanBonus['plan_code'];
        } else {
            $activePlanBonus = null;
        }

        $effectivePlan = $plans[$effectivePlanCode] ?? $basePlan;

        return [
            'base_plan_code' => $basePlanCode,
            'base_plan_label' => $basePlan['label'],
            'effective_plan_code' => $effectivePlanCode,
            'effective_plan_label' => $effectivePlan['label'],
            'effective_plan' => $effectivePlan,
            'active_plan_bonus' => $activePlanBonus,
        ];
    }

    /**
     * @return list<string>
     */
    public function allowedNotificationChannelsForUser(User $user): array
    {
        $effectivePlanCode = $this->effectivePlanContextForUser($user)['effective_plan_code'];

        return match ($effectivePlanCode) {
            'pro', 'enterprise' => ['email', 'sms', 'whatsapp'],
            default => ['email'],
        };
    }

    /**
     * @return array<string, array{label: string, summary: string, trial_days: int, benefits: list<string>, referral_rewards: list<string>, referral_plan_code: string|null, referral_plan_days: int, referral_support_priority_days: int}>
     */
    public function plans(): array
    {
        if (! Schema::hasTable('subscription_plans') || ! Schema::hasTable('subscription_plan_benefits')) {
            return $this->defaultPlans();
        }

        $this->ensureCatalogSeeded();

        $plans = SubscriptionPlan::query()
            ->with(['benefits' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        if ($plans->isEmpty()) {
            return $this->defaultPlans();
        }

        return $plans->mapWithKeys(function (SubscriptionPlan $plan): array {
            /** @var Collection<int, SubscriptionPlanBenefit> $benefits */
            $benefits = $plan->benefits;
            $trialDays = (int) ($plan->trial_days ?? 0);
            $referralPlanDays = (int) ($plan->referral_plan_days ?? 0);
            $referralSupportPriorityDays = (int) ($plan->referral_support_priority_days ?? 0);

            return [$plan->code => [
                'label' => $plan->label,
                'summary' => $plan->summary,
                'trial_days' => $trialDays,
                'benefits' => $benefits
                    ->where('kind', 'included')
                    ->pluck('label')
                    ->values()
                    ->all(),
                'referral_rewards' => $this->formatReferralRewards(
                    $plan->referral_plan_code,
                    $referralPlanDays,
                    $referralSupportPriorityDays,
                ),
                'referral_plan_code' => $plan->referral_plan_code,
                'referral_plan_days' => $referralPlanDays,
                'referral_support_priority_days' => $referralSupportPriorityDays,
            ]];
        })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function catalogForAdmin(): array
    {
        $plans = $this->plans();

        return collect($plans)
            ->map(function (array $plan, string $code): array {
                return [
                    'code' => $code,
                    'label' => $plan['label'],
                    'summary' => $plan['summary'],
                    'trial_days' => $plan['trial_days'],
                    'included_benefits_text' => implode("\n", $plan['benefits']),
                    'referral_plan_code' => $plan['referral_plan_code'],
                    'referral_plan_days' => $plan['referral_plan_days'],
                    'referral_support_priority_days' => $plan['referral_support_priority_days'],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function planOptions(): array
    {
        return collect($this->plans())
            ->mapWithKeys(fn (array $plan, string $code): array => [$code => $plan['label']])
            ->all();
    }

    public function paginateClientsForAdmin(?string $search = null, ?string $plan = null): LengthAwarePaginator
    {
        $query = User::query()
            ->where('role', 'client')
            ->with(['activeSubscription'])
            ->orderBy('name');

        $search = trim((string) $search);

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($plan === 'unassigned') {
            $query->whereDoesntHave('activeSubscription');
        } elseif ($plan !== null) {
            $query->whereHas('activeSubscription', fn ($subscription) => $subscription->where('subscriptions.plan', $plan));
        }

        return $query->orderBy('id')->paginate(config('libertas.admin_list_per_page'))->withQueryString();
    }

    /**
     * @param array{label: string, summary: string, trial_days: int, included_benefits_text: string, referral_plan_code: string|null, referral_plan_days: int, referral_support_priority_days: int} $payload
     */
    public function updatePlanDefinition(string $planCode, array $payload): SubscriptionPlan
    {
        $this->ensureCatalogSeeded();

        $plan = SubscriptionPlan::query()->firstOrCreate(
            ['code' => $planCode],
            [
                'label' => $payload['label'],
                'summary' => $payload['summary'],
                'trial_days' => $payload['trial_days'],
                'sort_order' => $this->defaultSortOrder($planCode),
                'is_active' => true,
                'referral_plan_code' => $payload['referral_plan_code'] ?: null,
                'referral_plan_days' => $payload['referral_plan_days'],
                'referral_support_priority_days' => $payload['referral_support_priority_days'],
            ]
        );

        DB::transaction(function () use ($plan, $payload): void {
            $plan->update([
                'label' => $payload['label'],
                'summary' => $payload['summary'],
                'trial_days' => $payload['trial_days'],
                'is_active' => true,
                'referral_plan_code' => $payload['referral_plan_code'] ?: null,
                'referral_plan_days' => $payload['referral_plan_days'],
                'referral_support_priority_days' => $payload['referral_support_priority_days'],
            ]);

            $this->syncPlanBenefits($plan, 'included', $payload['included_benefits_text']);
        });

        return $plan->fresh(['benefits']) ?? $plan;
    }

    public function activateForUser(
        User $user,
        string $plan,
        string $source = 'manual',
        bool $applyTrialRules = true
    ): Subscription
    {
        $plans = $this->plans();

        if (!array_key_exists($plan, $plans)) {
            throw new InvalidArgumentException("Unknown subscription plan [{$plan}].");
        }

        return DB::transaction(function () use ($user, $plan, $plans, $source, $applyTrialRules): Subscription {
            $now = now();
            User::withTrashed()->lockForUpdate()->findOrFail($user->id);
            $current = $user->subscriptions()
                ->whereIn('status', ['active', 'trialing'])
                ->latest('started_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($current instanceof Subscription && $current->isActive()) {
                $canReuse = $current->plan === $plan && ($applyTrialRules || ! $current->isTrialing());
                if ($canReuse || $source === 'auto_default') {
                    return $current;
                }
            }

            $carriedRewards = is_array($current?->metadata['earned_rewards'] ?? null)
                ? array_values($current->metadata['earned_rewards'])
                : [];

            $openSubscriptions = $user->subscriptions()->whereIn('status', ['active', 'trialing']);
            $expiration = ['status' => 'expired', 'updated_at' => $now];
            (clone $openSubscriptions)
                ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', $now))
                ->update($expiration + ['ends_at' => $now]);
            $openSubscriptions->update($expiration);

            $trialDays = $plans[$plan]['trial_days'];
            $trialEndsAt = $applyTrialRules && $trialDays > 0 ? $now->copy()->addDays($trialDays) : null;

            return $user->subscriptions()->create([
                'plan' => $plan,
                'status' => $trialEndsAt ? 'trialing' : 'active',
                'source' => $source,
                'started_at' => $now,
                'activated_at' => $now,
                'trial_ends_at' => $trialEndsAt,
                'ends_at' => null,
                'metadata' => [
                    'benefits' => $plans[$plan]['benefits'],
                    'referral_rewards' => $plans[$plan]['referral_rewards'],
                    'earned_rewards' => $carriedRewards,
                ],
            ]);
        });
    }

    public function ensureCurrentForUser(User $user): Subscription
    {
        $current = $user->activeSubscription()->first();

        if ($current instanceof Subscription && $current->isActive()) {
            return $current;
        }

        return $this->activateForUser($user, 'starter', 'auto_default');
    }

    public function assignPlanToClient(User $client, string $plan, bool $applyTrialRules = false): Subscription
    {
        return $this->activateForUser($client, $plan, 'admin_manual', $applyTrialRules);
    }

    /**
     * @return array<string, mixed>
     */
    public function rewardSnapshotForUser(User $user): array
    {
        $subscription = $this->ensureCurrentForUser($user);

        return $this->referralRewardSnapshotForPlan($subscription->plan);
    }

    public function referralRewardSnapshotForPlan(string $planCode): array
    {
        $plan = $this->plans()[$planCode] ?? $this->defaultPlans()['starter'];

        return [
            'plan' => $planCode,
            'plan_label' => $plan['label'],
            'rewards' => $this->structuredRewardsForPlan($plan),
        ];
    }

    /**
     * @param list<array<string, mixed>> $rewardSnapshot
     */
    public function grantReferralRewardsForUser(User $user, array $rewardSnapshot, ?int $sponsorshipId = null): Subscription
    {
        $subscription = $this->ensureCurrentForUser($user);
        $metadata = $subscription->metadata ?? [];
        $existingRewards = collect($metadata['earned_rewards'] ?? [])->values();

        $newRewards = collect($rewardSnapshot)
            ->map(function (array $reward) use ($sponsorshipId): array {
                return [
                    'label' => $reward['label'] ?? '',
                    'type' => $reward['type'] ?? '',
                    'granted_at' => now()->toIso8601String(),
                    'sponsorship_id' => $sponsorshipId,
                    'expires_at' => isset($reward['days']) && (int) $reward['days'] > 0
                        ? now()->addDays((int) $reward['days'])->toIso8601String()
                        : null,
                ];
            })
            ->filter(fn (array $reward): bool => $reward['label'] !== '')
            ->values();

        if ($newRewards->isEmpty()) {
            return $subscription;
        }

        foreach ($rewardSnapshot as $reward) {
            $label = (string) ($reward['label'] ?? '');
            $type = (string) ($reward['type'] ?? '');

            if ($label === '' || $type === '') {
                continue;
            }

            $days = (int) ($reward['days'] ?? 0);
            $endsAt = $days > 0 ? now()->copy()->addDays($days) : null;

            SubscriptionRewardGrant::query()->create([
                'user_id' => $user->id,
                'subscription_id' => $subscription->id,
                'parrainage_id' => $sponsorshipId,
                'type' => $type,
                'label' => $label,
                'metadata' => $reward,
                'granted_at' => now(),
                'starts_at' => now(),
                'ends_at' => $endsAt,
            ]);
        }

        $earnedRewards = $existingRewards
            ->reject(fn (array $reward): bool => $sponsorshipId !== null && ($reward['sponsorship_id'] ?? null) === $sponsorshipId)
            ->merge($newRewards)
            ->values()
            ->all();

        $subscription->forceFill([
            'metadata' => array_merge($metadata, [
                'earned_rewards' => $earnedRewards,
            ]),
        ])->save();

        return $subscription->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function buildVirtualCard(User $user): array
    {
        $subscription = $this->ensureCurrentForUser($user);
        $planContext = $this->effectivePlanContextForUser($user);
        $plan = $planContext['effective_plan'];
        $activeGrants = $this->activeRewardGrantsForUser($user);
        $earnedRewards = collect($subscription->metadata['earned_rewards'] ?? [])
            ->filter(fn (mixed $reward): bool => is_array($reward) && filled($reward['label'] ?? null))
            ->values()
            ->all();
        $activeRewardLabels = $activeGrants
            ->map(function (SubscriptionRewardGrant $grant): array {
                return [
                    'label' => $grant->label,
                    'type' => $grant->type,
                    'expires_at' => $grant->ends_at?->toIso8601String(),
                ];
            })
            ->values()
            ->all();
        $activePlanBonus = $planContext['active_plan_bonus'];

        return [
            'plan' => $planContext['effective_plan_code'],
            'base_plan' => $planContext['base_plan_code'],
            'plan_label' => $plan['label'],
            'summary' => $plan['summary'],
            'status_label' => $this->statusLabel($subscription, $planContext['effective_plan_code'], $activePlanBonus),
            'status_tone' => $subscription->isTrialing() ? 'text-bg-warning' : 'text-bg-light',
            'member_code' => $this->memberCode($user),
            'benefits' => $plan['benefits'],
            'earned_rewards' => $earnedRewards,
            'active_reward_grants' => $activeRewardLabels,
            'active_plan_bonus' => $activePlanBonus,
            'period_label' => $this->periodLabel($subscription),
            'sales_enabled' => $this->salesEnabled(),
            'details_route' => route('client.subscription.show'),
            'details_label' => __('Voir ma carte d’abonné'),
            'cta_route' => route('client.subscription.show'),
            'cta_label' => __('Gérer ma formule'),
            'secondary_route' => route('client.referrals.index'),
            'secondary_label' => __('Partager mon code parrain'),
            'plan_focus_title' => $this->planFocusTitle($planContext['effective_plan_code']),
            'plan_focus_body' => $this->planFocusBody($planContext['effective_plan_code']),
            'sharing_body' => __('Votre code parrain reste actif, même avec la formule gratuite. Partagez-le quand vous voulez depuis votre espace client.'),
        ];
    }

    /**
     * @return array{mode: string, message?: string, redirect_url?: string}
     */
    public function beginClientCheckout(User $user, string $planCode, PaymentService $paymentService): array
    {
        $planCode = strtolower(trim($planCode));
        if ($planCode === 'pro' && ! $this->salesEnabled()) {
            throw ValidationException::withMessages(['subscription' => __('subscription_sales.paused')]);
        }

        $basePlanCode = $this->effectivePlanContextForUser($user)['base_plan_code'];

        if (! array_key_exists($planCode, $this->clientOfferDefinitions())) {
            throw new InvalidArgumentException("Unknown client checkout plan [{$planCode}].");
        }

        if ($planCode === $basePlanCode) {
            return [
                'mode' => 'noop',
                'message' => __('Votre compte utilise déjà cette formule.'),
            ];
        }

        if ($planCode === 'starter') {
            $this->activateForUser($user, 'starter', 'client_portal_switch', false);

            return [
                'mode' => 'activated',
                'message' => __('Votre formule Starter est maintenant active.'),
            ];
        }

        if ($planCode !== 'pro') {
            throw new InvalidArgumentException(__('Cette formule ne peut pas être activée en ligne pour le moment.'));
        }

        $offer = $this->clientOfferDefinitions()['pro'];

        $result = $paymentService->initiate(
            user: $user,
            amount: (float) $offer['price_xof'],
            description: __('Activation de la formule Pro'),
            gatewayName: 'fedapay',
            callbackUrl: route('client.subscription.show', ['payment' => 'success']),
            cancelUrl: route('client.subscription.show', ['payment' => 'cancelled']),
            currency: 'XOF',
            metadata: [
                'purpose' => 'subscription_plan_change',
                'subscription_plan' => 'pro',
            ],
        );

        return [
            'mode' => 'redirect',
            'redirect_url' => $result['redirect_url'],
        ];
    }

    public function hasActiveSupportPriority(User $user): bool
    {
        return $this->activeRewardGrantsForUser($user)
            ->contains(fn (SubscriptionRewardGrant $grant): bool => $grant->type === 'support_priority');
    }

    private function memberCode(User $user): string
    {
        return 'AUTS-' . str_pad((string) $user->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @param array<string, mixed>|null $activePlanBonus
     */
    private function statusLabel(Subscription $subscription, string $effectivePlanCode, ?array $activePlanBonus = null): string
    {
        if ($activePlanBonus !== null && $effectivePlanCode !== $subscription->plan) {
            return __('Accès :plan temporaire', ['plan' => $this->resolvePlanLabel($effectivePlanCode)]);
        }

        if ($subscription->plan === 'starter' && $subscription->status === 'active') {
            return __('Accès gratuit');
        }

        if ($subscription->isTrialing()) {
            return __('Essai actif');
        }

        return match ($subscription->status) {
            'active' => __('Formule active'),
            'expired' => __('Abonnement expiré'),
            'cancelled' => __('Abonnement suspendu'),
            default => __('Abonnement en cours'),
        };
    }

    private function periodLabel(Subscription $subscription): ?string
    {
        if ($subscription->isTrialing()) {
            /** @var Carbon $trialEndsAt */
            $trialEndsAt = $subscription->trial_ends_at;

            return __('Essai jusqu’au :date', [
                'date' => $trialEndsAt->timezone(config('libertas.timezone_display'))->translatedFormat('d M Y'),
            ]);
        }

        if ($subscription->ends_at !== null) {
            return __('subscription_sales.active_until', [
                'date' => $subscription->ends_at->timezone(config('libertas.timezone_display'))->translatedFormat('d M Y'),
            ]);
        }

        if ($subscription->started_at === null) {
            return null;
        }

        return __('Actif depuis :date', [
            'date' => $subscription->started_at->timezone(config('libertas.timezone_display'))->translatedFormat('d M Y'),
        ]);
    }

    private function planFocusTitle(string $planCode): string
    {
        return match ($planCode) {
            'pro' => __('Votre formule Pro vous donne une lecture plus structurée'),
            'enterprise' => __('Votre formule Entreprise accompagne la gestion de flotte'),
            default => __('Votre formule gratuite couvre déjà l’essentiel'),
        };
    }

    private function planFocusBody(string $planCode): string
    {
        return match ($planCode) {
            'pro' => __('Vous gardez une vue plus large sur vos dossiers, vos urgences et vos paiements, avec un accompagnement prêt à monter en charge.'),
            'enterprise' => __('Vous disposez d’un cadre plus adapté pour suivre plusieurs véhicules, répartir les responsabilités et préparer une démo dédiée.'),
            default => __('Votre espace Starter vous permet déjà de suivre vos véhicules, retrouver vos pièces essentielles et recevoir les rappels utiles sans frais d’entrée.'),
        };
    }

    /**
     * @return array<string, array{label: string, summary: string, trial_days: int, benefits: list<string>, referral_rewards: list<string>, referral_plan_code: string|null, referral_plan_days: int, referral_support_priority_days: int}>
     */
    private function defaultPlans(): array
    {
        return [
            'starter' => [
                'label' => __('Formule Starter'),
                'summary' => __('Votre espace suit vos véhicules, vos pièces essentielles et vos rappels sans engagement.'),
                'trial_days' => 0,
                'benefits' => [
                    __('Suivi de vos véhicules depuis un seul espace'),
                    __('Surveillance des pièces essentielles à renouveler'),
                    __('Rappels utiles avant les dates importantes'),
                ],
                'referral_rewards' => [
                    __('Accès Pro pendant 7 jours après validation d’un parrainage'),
                    __('Support prioritaire pendant 7 jours après validation d’un parrainage'),
                ],
                'referral_plan_code' => 'pro',
                'referral_plan_days' => 7,
                'referral_support_priority_days' => 7,
            ],
            'pro' => [
                'label' => __('Formule Pro'),
                'summary' => __('Votre formule Pro garde une vue plus large sur vos dossiers avec un essai actif dès l’inscription.'),
                'trial_days' => 30,
                'benefits' => [
                    __('Vue élargie sur vos véhicules et leurs échéances'),
                    __('Priorisation plus nette des urgences et des paiements'),
                    __('Accompagnement pour passer à un usage plus structuré'),
                ],
                'referral_rewards' => [
                    __('Support prioritaire pendant 14 jours après validation d’un parrainage'),
                ],
                'referral_plan_code' => null,
                'referral_plan_days' => 0,
                'referral_support_priority_days' => 14,
            ],
            'enterprise' => [
                'label' => __('Formule Entreprise'),
                'summary' => __('Votre organisation suit la flotte, les responsables et les prochaines actions depuis une vue centralisée.'),
                'trial_days' => 0,
                'benefits' => [
                    __('Lecture centralisée de plusieurs véhicules'),
                    __('Coordination entre responsables et suivi partagé'),
                    __('Parcours dédié pour les besoins flotte et démo'),
                ],
                'referral_rewards' => [
                    __('Support prioritaire pendant 21 jours après validation d’un parrainage'),
                ],
                'referral_plan_code' => null,
                'referral_plan_days' => 0,
                'referral_support_priority_days' => 21,
            ],
        ];
    }

    private function ensureCatalogSeeded(): void
    {
        if (! Schema::hasTable('subscription_plans') || ! Schema::hasTable('subscription_plan_benefits')) {
            return;
        }

        if (SubscriptionPlan::query()->exists()) {
            return;
        }

        DB::transaction(function (): void {
            foreach ($this->defaultPlans() as $code => $plan) {
                $model = SubscriptionPlan::query()->create([
                    'code' => $code,
                    'label' => $plan['label'],
                    'summary' => $plan['summary'],
                    'trial_days' => $plan['trial_days'],
                    'sort_order' => $this->defaultSortOrder($code),
                    'is_active' => true,
                    'referral_plan_code' => $plan['referral_plan_code'],
                    'referral_plan_days' => $plan['referral_plan_days'],
                    'referral_support_priority_days' => $plan['referral_support_priority_days'],
                ]);

                foreach ($plan['benefits'] as $index => $label) {
                    $model->benefits()->create([
                        'kind' => 'included',
                        'label' => $label,
                        'sort_order' => $index + 1,
                        'is_active' => true,
                    ]);
                }
            }
        });
    }

    private function syncPlanBenefits(SubscriptionPlan $plan, string $kind, string $rawBenefits): void
    {
        $labels = collect(preg_split('/\R/u', $rawBenefits) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter()
            ->values();

        $plan->benefits()->where('kind', $kind)->delete();

        foreach ($labels as $index => $label) {
            $plan->benefits()->create([
                'kind' => $kind,
                'label' => $label,
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }

    private function defaultSortOrder(string $planCode): int
    {
        return match ($planCode) {
            'starter' => 1,
            'pro' => 2,
            'enterprise' => 3,
            default => 99,
        };
    }

    /**
     * @param array{referral_plan_code: string|null, referral_plan_days: int, referral_support_priority_days: int} $plan
     * @return list<array<string, mixed>>
     */
    private function structuredRewardsForPlan(array $plan): array
    {
        $rewards = [];

        if (($plan['referral_plan_code'] ?? null) !== null && (int) ($plan['referral_plan_days'] ?? 0) > 0) {
            $rewardPlanCode = (string) $plan['referral_plan_code'];
            $rewardPlanLabel = $this->resolvePlanLabel($rewardPlanCode);
            $rewardPlanDays = (int) $plan['referral_plan_days'];

            $rewards[] = [
                'type' => 'plan_access',
                'label' => __('Accès :plan pendant :count jours', [
                    'plan' => $rewardPlanLabel,
                    'count' => $rewardPlanDays,
                ]),
                'plan_code' => $rewardPlanCode,
                'plan_label' => $rewardPlanLabel,
                'days' => $rewardPlanDays,
            ];
        }

        if ((int) ($plan['referral_support_priority_days'] ?? 0) > 0) {
            $supportDays = (int) $plan['referral_support_priority_days'];

            $rewards[] = [
                'type' => 'support_priority',
                'label' => __('Support prioritaire pendant :count jours', ['count' => $supportDays]),
                'days' => $supportDays,
            ];
        }

        return $rewards;
    }

    /**
     * @return list<string>
     */
    private function formatReferralRewards(?string $rewardPlanCode, int $rewardPlanDays, int $supportPriorityDays): array
    {
        $labels = [];

        if ($rewardPlanCode !== null && $rewardPlanDays > 0) {
            $rewardPlanLabel = $this->resolvePlanLabel($rewardPlanCode);
            $labels[] = __('Accès :plan pendant :count jours après validation d’un parrainage', [
                'plan' => $rewardPlanLabel,
                'count' => $rewardPlanDays,
            ]);
        }

        if ($supportPriorityDays > 0) {
            $labels[] = __('Support prioritaire pendant :count jours après validation d’un parrainage', [
                'count' => $supportPriorityDays,
            ]);
        }

        return $labels;
    }

    /**
     * @return Collection<int, SubscriptionRewardGrant>
     */
    private function activeRewardGrantsForUser(User $user): Collection
    {
        if (! Schema::hasTable('subscription_reward_grants')) {
            return collect();
        }

        return SubscriptionRewardGrant::query()
            ->where('user_id', $user->id)
            ->where('starts_at', '<=', now())
            ->where(function ($query): void {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            })
            ->orderByDesc('granted_at')
            ->get();
    }

    private function resolvePlanLabel(string $planCode): string
    {
        if (Schema::hasTable('subscription_plans')) {
            $label = SubscriptionPlan::query()
                ->where('code', $planCode)
                ->value('label');

            if (is_string($label) && $label !== '') {
                return $label;
            }
        }

        return $this->defaultPlans()[$planCode]['label'] ?? strtoupper($planCode);
    }

    /**
     * @return array<string, array{checkout_mode: string, price_xof: int, price_label: string, billing_note: string}>
     */
    private function clientOfferDefinitions(): array
    {
        return [
            'starter' => [
                'checkout_mode' => 'free',
                'price_xof' => 0,
                'price_label' => __('Gratuit'),
                'billing_note' => __('Pour démarrer simplement, sans carte bancaire.'),
            ],
            'pro' => [
                'checkout_mode' => 'pay',
                'price_xof' => 5000,
                'price_label' => __('5 000 FCFA / mois'),
                'billing_note' => __('Paiement en ligne pour ouvrir les alertes WhatsApp, SMS et le suivi étendu.'),
            ],
            'enterprise' => [
                'checkout_mode' => 'contact',
                'price_xof' => 0,
                'price_label' => __('Sur devis'),
                'billing_note' => __('Pour une flotte, des responsables multiples ou un besoin de démonstration dédiée.'),
            ],
        ];
    }

    private function checkoutOfferBadge(string $planCode, bool $isBaseCurrent, bool $isEffectiveCurrent): string
    {
        if ($isBaseCurrent) {
            return __('Formule actuelle');
        }

        if ($isEffectiveCurrent) {
            return __('Accès temporaire actif');
        }

        return match ($planCode) {
            'pro' => __('Activation en ligne'),
            'enterprise' => __('Accompagnement dédié'),
            default => __('Accès immédiat'),
        };
    }

    /**
     * @param array<string, mixed>|null $activePlanBonus
     */
    private function checkoutOfferHelper(
        string $planCode,
        bool $isBaseCurrent,
        bool $hasTemporaryAccess,
        ?array $activePlanBonus,
    ): string {
        if ($isBaseCurrent) {
            return __('Cette formule pilote déjà votre abonnement de base.');
        }

        if ($hasTemporaryAccess && $planCode === 'pro') {
            $expiry = null;

            if (is_array($activePlanBonus) && ! empty($activePlanBonus['expires_at'])) {
                $expiry = Carbon::parse((string) $activePlanBonus['expires_at'])
                    ->timezone(config('libertas.timezone_display'))
                    ->translatedFormat('d M Y');
            }

            return $expiry !== null
                ? __('Votre bonus Pro est actif jusqu’au :date. Payez maintenant pour garder cet accès sans coupure.', ['date' => $expiry])
                : __('Votre bonus Pro est déjà actif. Payez maintenant pour garder cet accès après le bonus.');
        }

        return match ($planCode) {
            'starter' => __('Revenez à une formule gratuite si vous souhaitez simplement conserver l’essentiel.'),
            'pro' => __('Passez en ligne à Pro pour élargir vos canaux d’alerte et structurer votre suivi.'),
            default => __('Notre équipe reprend avec vous le besoin flotte, le dimensionnement et la formule adaptée.'),
        };
    }

    private function checkoutOfferActionLabel(string $planCode, bool $isBaseCurrent, bool $hasTemporaryAccess): string
    {
        if ($isBaseCurrent) {
            return __('Formule actuelle');
        }

        return match ($planCode) {
            'starter' => __('Revenir à Starter'),
            'pro' => $hasTemporaryAccess
                ? __('Conserver la formule Pro')
                : __('Passer à Pro'),
            default => __('Parler à l’équipe'),
        };
    }
}
