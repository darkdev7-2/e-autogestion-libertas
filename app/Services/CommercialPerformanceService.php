<?php

namespace App\Services;

use App\Models\CommercialAttribution;
use App\Models\Payment;
use App\Models\PaymentRefundReconciliation;
use App\Models\ServiceRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CommercialPerformanceService
{
    public function overview(array $period): Builder
    {
        $totals = DB::query()->fromSub($this->clients($period)->toBase(), 'attributed_clients')
            ->select('commercial_id')
            ->selectRaw('COUNT(*) AS registered_count')
            ->selectRaw('SUM(activated) AS activated_count')
            ->selectRaw('COUNT(first_paid_at) AS paying_count')
            ->selectRaw('SUM(receipts) AS receipts')
            ->groupBy('commercial_id');

        return User::withTrashed()->whereNotNull('users.commercial_code')
            ->leftJoinSub($totals, 'performance', 'performance.commercial_id', '=', 'users.id')
            ->select('users.id', 'users.role', 'users.name', 'users.commercial_code', 'users.status', 'users.deleted_at')
            ->selectRaw('COALESCE(performance.registered_count, 0) AS registered_count')
            ->selectRaw('COALESCE(performance.activated_count, 0) AS activated_count')
            ->selectRaw('COALESCE(performance.paying_count, 0) AS paying_count')
            ->selectRaw('COALESCE(performance.receipts, 0) AS receipts')
            ->orderByDesc('paying_count')->orderBy('users.name')->orderBy('users.id');
    }

    public function clients(array $period, ?User $commercial = null): Builder
    {
        $timezone = config('libertas.timezone_display', config('app.timezone'));
        $start = isset($period['du']) ? CarbonImmutable::parse($period['du'], $timezone)->startOfDay()->setTimezone(config('app.timezone')) : null;
        $end = isset($period['au']) ? CarbonImmutable::parse($period['au'], $timezone)->startOfDay()->addDay()->setTimezone(config('app.timezone')) : null;

        $refund = PaymentRefundReconciliation::query()->select('refunded_amount')
            ->whereColumn('payment_id', 'payments.id')->orderByDesc('id')->limit(1);

        $payments = Payment::query()
            ->where('gateway', 'fedapay')->where('gateway_environment', 'live')->where('currency', 'XOF')
            ->whereNotNull('paid_at')->whereIn('status', ['approved', 'refunded'])
            ->whereExists(function ($query) use ($commercial): void {
                $query->from('commercial_attributions')->whereColumn('client_id', 'payments.user_id')
                    ->when($commercial, fn ($query) => $query->where('commercial_id', $commercial->id));
            })
            ->where(function (Builder $query): void {
                $query->where('payable_type', (new ServiceRequest())->getMorphClass())
                    ->orWhere('metadata->purpose', 'subscription_plan_change');
            })
            ->select('user_id')
            ->selectRaw('MIN(paid_at) AS first_paid_at')
            ->selectRaw("SUM(CASE WHEN status = 'approved' AND refunded_at IS NULL
                THEN amount - COALESCE(({$refund->toSql()}), 0) ELSE 0 END) AS receipts")
            ->groupBy('user_id');

        return CommercialAttribution::query()
            ->join('users as clients', 'clients.id', '=', 'commercial_attributions.client_id')
            ->leftJoinSub($payments, 'live_payments', 'live_payments.user_id', '=', 'clients.id')
            ->where('clients.role', 'client')->whereNull('clients.deleted_at')
            ->whereNotNull('commercial_attributions.commercial_id')
            ->when($commercial, fn (Builder $query) => $query->where('commercial_attributions.commercial_id', $commercial->id))
            ->when($start, fn (Builder $query) => $query->where('clients.created_at', '>=', $start))
            ->when($end, fn (Builder $query) => $query->where('clients.created_at', '<', $end))
            ->select('commercial_attributions.*', 'clients.name as client_name', 'clients.created_at as registered_at', 'live_payments.first_paid_at')
            ->selectRaw('COALESCE(live_payments.receipts, 0) AS receipts')
            ->selectRaw('CASE WHEN commercial_attributions.activated_at IS NULL THEN 0 ELSE 1 END AS activated');
    }

    public function totals(Builder $clients): object
    {
        return DB::query()->fromSub($clients->toBase(), 'attributed_clients')
            ->selectRaw('COUNT(*) AS registered_count, COALESCE(SUM(activated), 0) AS activated_count, COUNT(first_paid_at) AS paying_count, COALESCE(SUM(receipts), 0) AS receipts')
            ->first();
    }
}
