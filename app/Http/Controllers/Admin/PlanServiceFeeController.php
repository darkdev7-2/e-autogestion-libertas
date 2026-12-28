<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePlanServiceFeeRequest;
use App\Models\ServiceFee;
use App\Models\SubscriptionPlan;
use App\Services\PlanServicePricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanServiceFeeController extends Controller
{
    public function __construct(private readonly PlanServicePricing $pricing) {}

    public function index(Request $request, SubscriptionPlan $plan): View
    {
        $billing = $this->listFilters($request)['billing'] ?? null;
        $customFees = $plan->serviceFees()->get()->keyBy('id');
        $discounts = $customFees->map(fn (ServiceFee $fee) => $this->pricing->discountedFee($fee, $fee->pivot));
        $included = $discounts->filter(fn (?int $price) => $price === 0)->keys()->all();
        $fixed = $discounts->filter(fn (?int $price) => $price > 0)->keys()->all();
        $query = ServiceFee::query();
        $total = $query->count();

        match ($billing) {
            ServiceFee::MODE_INCLUDED => $query->whereIntegerInRaw('id', $included),
            ServiceFee::MODE_FIXED => $query->whereIntegerInRaw('id', $fixed),
            ServiceFee::MODE_CATALOGUE => $query->whereIntegerNotInRaw('id', [...$included, ...$fixed]),
            default => null,
        };

        return view('admin.subscriptions.service-fees', [
            'plan' => $plan,
            'plans' => SubscriptionPlan::query()->orderBy('sort_order')->orderBy('id')->get(['code', 'label']),
            'fees' => $query->orderBy('id')->paginate(config('libertas.admin_list_per_page'))->appends(array_filter(['billing' => $billing])),
            'customFees' => $customFees,
            'discounts' => $discounts,
            'billing' => $billing,
            'modeCounts' => [
                'included' => count($included),
                'fixed' => count($fixed),
                'catalogue' => $total - count($included) - count($fixed),
                'all' => $total,
            ],
        ]);
    }

    public function edit(Request $request, SubscriptionPlan $plan, ServiceFee $serviceFee): View
    {
        $terms = $plan->serviceFees()->whereKey($serviceFee->id)->first()?->pivot;

        return view('admin.subscriptions.edit-service-fee', [
            'plan' => $plan,
            'fee' => $serviceFee,
            'terms' => $terms,
            'catalogueFallback' => $terms?->mode === ServiceFee::MODE_FIXED && $this->pricing->discountedFee($serviceFee, $terms) === null,
            'filters' => $this->listFilters($request),
        ]);
    }

    public function update(UpdatePlanServiceFeeRequest $request, SubscriptionPlan $plan, ServiceFee $serviceFee): RedirectResponse|Response
    {
        $terms = $request->validated();
        $filters = $request->boolean('from_list') ? $this->listFilters($request) : [];

        if ($terms['mode'] === ServiceFee::MODE_CATALOGUE) {
            $plan->serviceFees()->detach($serviceFee);
        } else {
            DB::table('subscription_plan_service_fees')->upsert([[
                'subscription_plan_id' => $plan->id,
                'service_fee_id' => $serviceFee->id,
                'mode' => $terms['mode'],
                'fee' => $terms['fee'] ?? null,
            ]], ['subscription_plan_id', 'service_fee_id'], ['mode', 'fee']);
        }

        $redirect = redirect()->route('admin.subscriptions.service-fees.index', ['plan' => $plan->code] + $filters)
            ->with('success', __('Tarif de la formule mis à jour.'));

        return $this->respondToAdminEdit($request, $redirect);
    }

    private function listFilters(Request $request): array
    {
        return array_filter($request->validate([
            'billing' => ['nullable', Rule::in([ServiceFee::MODE_CATALOGUE, ServiceFee::MODE_FIXED, ServiceFee::MODE_INCLUDED])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]), 'filled');
    }
}
