<?php

namespace App\Support;

use App\Models\PublicServiceRequest;
use App\Models\ServiceRequest;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;

class ProviderDashboardQueue
{
    public function data(mixed $selectedQueue): array
    {
        $queries = [
            'public' => PublicServiceRequest::query()->whereIn('status', [
                PublicServiceRequest::STATUS_NEW,
                PublicServiceRequest::STATUS_CONTACTED,
                PublicServiceRequest::STATUS_QUALIFIED,
            ])->whereNull('converted_service_request_id'),
            'quotes' => ServiceRequest::query()->where('status', ServiceRequest::STATUS_PENDING)
                ->with(['client', 'vehicle', 'publicServiceRequest']),
            'internal' => ServiceRequest::query()->where('status', ServiceRequest::STATUS_IN_PROGRESS)
                ->whereNull('partner_id')->with(['client', 'vehicle', 'publicServiceRequest']),
            'tickets' => Ticket::query()->where('status', 'open')->with('user'),
        ];
        $counts = array_map(fn (Builder $query) => $query->count(), $queries);
        $queue = is_string($selectedQueue) && isset($queries[$selectedQueue])
            ? $selectedQueue
            : (array_key_first(array_filter($counts)) ?? 'public');

        $records = $queries[$queue]->oldest()->orderBy('id')
            ->paginate(config('libertas.admin_list_per_page'))->appends(['queue' => $queue]);

        return compact('counts', 'queue', 'records');
    }
}
