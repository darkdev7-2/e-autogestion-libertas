<?php

namespace App\Support;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PartnerRequestQueue
{
    public const FILTERS = ['ready', 'started', 'waiting', 'history', 'all'];

    private const WAITING = [ServiceRequest::STATUS_PENDING, ServiceRequest::STATUS_QUOTED];

    private const HISTORY = [ServiceRequest::STATUS_COMPLETED, ServiceRequest::STATUS_CANCELLED];

    public function counts(User $partner, string $search = '', ?string $vehicleType = null): array
    {
        $counts = $this->matching($partner, $search, $vehicleType)->toBase()
            ->selectRaw('status, COUNT(*) AS total, COUNT(partner_started_at) AS started')
            ->groupBy('status')->get()->keyBy('status');
        $work = $counts->get(ServiceRequest::STATUS_IN_PROGRESS);

        return [
            'ready' => (int) ($work->total ?? 0) - (int) ($work->started ?? 0),
            'started' => (int) ($work->started ?? 0),
            'waiting' => (int) $counts->only(self::WAITING)->sum('total'),
            'history' => (int) $counts->only(self::HISTORY)->sum('total'),
            'all' => (int) $counts->sum('total'),
        ];
    }

    public function requests(User $partner, string $stage, string $search = '', ?string $vehicleType = null): Builder
    {
        $query = $this->matching($partner, $search, $vehicleType)->with(['client', 'vehicle', 'publicServiceRequest']);
        match ($stage) {
            'ready' => $query->where('status', ServiceRequest::STATUS_IN_PROGRESS)->whereNull('partner_started_at'),
            'started' => $query->where('status', ServiceRequest::STATUS_IN_PROGRESS)->whereNotNull('partner_started_at'),
            'waiting' => $query->whereIn('status', self::WAITING),
            'history' => $query->whereIn('status', self::HISTORY),
            'open' => $query->whereIn('status', [...self::WAITING, ServiceRequest::STATUS_IN_PROGRESS]),
            default => null,
        };

        return $query->orderByRaw('CASE WHEN status = ? AND partner_started_at IS NULL THEN 0 WHEN status = ? THEN 1 WHEN status IN (?, ?) THEN 2 ELSE 3 END', [
            ServiceRequest::STATUS_IN_PROGRESS, ServiceRequest::STATUS_IN_PROGRESS, ...self::WAITING,
        ])->latest()->orderByDesc('id');
    }

    private function matching(User $partner, string $search, ?string $vehicleType): Builder
    {
        $query = ServiceRequest::query()->assignedTo($partner)->forVehicleType($vehicleType);
        if ($search === '') {
            return $query;
        }

        $reference = preg_match('/\A(?:PRE[- ]?)?([0-9]{1,19})\z/i', $search, $matches) ? (int) $matches[1] : null;
        $term = '%'.$search.'%';

        return $query->where(fn (Builder $matches) => $matches
            ->whereHas('client', fn (Builder $client) => $client->whereLike('name', $term))
            ->orWhereHas('vehicle', fn (Builder $vehicle) => $vehicle->whereLike('immatriculation', $term))
            ->orWhereHas('publicServiceRequest', fn (Builder $guest) => $guest->where(fn (Builder $contact) => $contact
                ->whereLike('full_name', $term)->orWhereLike('immatriculation', $term)))
            ->when($reference !== null, fn (Builder $matches) => $matches->orWhere('service_requests.id', $reference)));
    }
}
