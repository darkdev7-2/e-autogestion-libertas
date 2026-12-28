<?php

namespace App\Services;

use App\Models\ServiceFee;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Relations\Pivot;

class PlanServicePricing
{
    public function discountedFee(ServiceFee $serviceFee, ?Pivot $terms): ?int
    {
        if ($terms?->mode === ServiceFee::MODE_INCLUDED) {
            return 0;
        }

        $price = (int) ($terms?->fee ?? 0);

        return $terms?->mode === ServiceFee::MODE_FIXED && $price > 0 && $price < $serviceFee->fee
            ? $price
            : null;
    }

    public function publicOffers(): array
    {
        return SubscriptionPlan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->with(['serviceFees' => fn ($fees) => $fees->where('is_published', true)->orderBy('service_fees.id')])
            ->get()
            ->map(function (SubscriptionPlan $plan): array {
                $services = [];
                foreach ($plan->serviceFees as $serviceFee) {
                    $price = $this->discountedFee($serviceFee, $serviceFee->pivot);
                    if ($price !== null) {
                        $services[] = ['service' => $serviceFee, 'fee' => $price];
                    }
                }

                return ['label' => $plan->label, 'services' => $services];
            })
            ->filter(fn (array $plan): bool => $plan['services'] !== [])
            ->values()
            ->all();
    }
}
