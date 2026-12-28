<?php

namespace App\Services;

use App\Models\ServiceFee;
use App\Models\ServiceRequest;
use Illuminate\Validation\ValidationException;

class ServiceQuotePricing
{
    // The total must fit the existing decimal(10, 2) amount column.
    public const MAX_TOTAL = 99_999_999;

    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        private readonly PlanServicePricing $planPricing,
    ) {}

    public function optionsFor(ServiceRequest $request): array
    {
        $fees = ServiceFee::published()
            ->where('request_type', $request->type_prestation)
            ->get();

        $client = $request->client;
        if ($fees->isNotEmpty() && $client?->hasAppRole('client')) {
            $code = $this->subscriptionService->effectivePlanContextForUser($client)['effective_plan_code'];
            $fees->load(['subscriptionPlans' => fn ($plans) => $plans->where('code', $code)->where('is_active', true)]);
        }

        return $fees->mapWithKeys(function (ServiceFee $fee): array {
            $plan = $fee->relationLoaded('subscriptionPlans') ? $fee->subscriptionPlans->first() : null;
            $discount = $this->planPricing->discountedFee($fee, $plan?->pivot);

            return [$fee->code => [
                'label' => $fee->label,
                'fee' => $discount ?? $fee->fee,
                'plan_label' => $discount !== null ? $plan->label : null,
            ]];
        })->all();
    }

    public function requiresCatalog(ServiceRequest $request): bool
    {
        return in_array($request->type_prestation, [
            ServiceRequest::TYPE_ASSURANCE,
            ServiceRequest::TYPE_TVM,
            ServiceRequest::TYPE_VISITE_TECHNIQUE,
        ], true);
    }

    public function catalogVersion(array $options): string
    {
        return hash('sha256', serialize($options));
    }

    public function snapshot(ServiceRequest $request, array $validated): array
    {
        $options = $this->optionsFor($request);
        $version = $validated['catalog_version'] ?? null;
        $manualAmount = isset($validated['amount']) && ! isset($validated['tariff']);
        if (($version !== null && $version !== $this->catalogVersion($options)) || ($options !== [] && $manualAmount)) {
            throw ValidationException::withMessages([
                'catalog_version' => __('Les tarifs ont changé. Vérifiez le montant actualisé avant d’émettre le devis.'),
            ]);
        }

        if ($options === []) {
            if ($this->requiresCatalog($request) || isset($validated['tariff'])) {
                throw ValidationException::withMessages(['tariff' => __('Aucun tarif publié pour cette démarche.')]);
            }

            if (! isset($validated['amount'])) {
                throw ValidationException::withMessages(['amount' => __('Saisissez le montant du devis.')]);
            }

            return ['amount' => (int) $validated['amount']];
        }

        $key = $validated['tariff'] ?? (count($options) === 1 ? array_key_first($options) : null);
        if (! isset($options[$key])) {
            throw ValidationException::withMessages([
                'tariff' => __('Choisissez un tarif publié pour cette démarche.'),
            ]);
        }

        $fee = $options[$key]['fee'];
        $external = (int) ($validated['external_amount'] ?? 0);
        $requiresPremium = $request->type_prestation === ServiceRequest::TYPE_ASSURANCE;
        if ($requiresPremium && $external < 1) {
            throw ValidationException::withMessages(['external_amount' => __('Saisissez le montant de la prime d’assurance.')]);
        }
        if (! $requiresPremium && $external !== 0) {
            throw ValidationException::withMessages(['external_amount' => __('Ce tarif correspond aux frais de service.')]);
        }
        if ($fee + $external > self::MAX_TOTAL) {
            throw ValidationException::withMessages([
                'external_amount' => __('Le devis ne peut pas dépasser :amount FCFA.', ['amount' => number_format(self::MAX_TOTAL, 0, '', ' ')]),
            ]);
        }

        return [
            'quote_tariff' => $key,
            'quote_tariff_label' => $options[$key]['label'],
            'quote_plan_label' => $options[$key]['plan_label'],
            'quote_service_fee' => $fee,
            'quote_external_amount' => $external > 0 ? $external : null,
            'amount' => $fee + $external,
        ];
    }
}
