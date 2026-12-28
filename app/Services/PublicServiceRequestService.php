<?php

namespace App\Services;

use App\Models\PublicServiceRequest;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicServiceRequestService
{
    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): PublicServiceRequest
    {
        return PublicServiceRequest::create([
            'service_type' => PublicServiceRequest::TYPE_VISITE_TECHNIQUE,
            'full_name' => $data['full_name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?: null,
            'immatriculation' => $data['immatriculation'],
            'type_vehicule' => $data['type_vehicule'] ?? null,
            'vehicle_make' => $data['vehicle_make'] ?: null,
            'vehicle_model' => $data['vehicle_model'] ?: null,
            'requested_date' => $data['requested_date'],
            'requested_time' => $data['requested_time'],
            'pickup_mode' => $data['pickup_mode'],
            'pickup_address' => $data['pickup_address'] ?: null,
            'notes' => $data['notes'] ?: null,
            'status' => PublicServiceRequest::STATUS_NEW,
        ]);
    }

    public function paginateForAdmin(?string $status = null, ?string $search = null, ?int $perPage = null): LengthAwarePaginator
    {
        return $this->baseAdminQuery($search)
            ->with(['convertedServiceRequest', 'convertedBy'])
            ->when($status !== null && $status !== '', function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->orderByRaw("
                CASE
                    WHEN status = 'new' THEN 0
                    WHEN status = 'contacted' THEN 1
                    WHEN status = 'qualified' THEN 2
                    WHEN status = 'converted' THEN 3
                    ELSE 4
                END
            ")
            ->orderBy('requested_date')
            ->latest('id')
            ->paginate($perPage ?? config('libertas.admin_list_per_page'));
    }

    /**
     * @return array<string, int>
     */
    public function summaryForAdmin(?string $search = null): array
    {
        $query = $this->baseAdminQuery($search);

        return [
            PublicServiceRequest::STATUS_NEW => (clone $query)->where('status', PublicServiceRequest::STATUS_NEW)->count(),
            PublicServiceRequest::STATUS_CONTACTED => (clone $query)->where('status', PublicServiceRequest::STATUS_CONTACTED)->count(),
            PublicServiceRequest::STATUS_QUALIFIED => (clone $query)->where('status', PublicServiceRequest::STATUS_QUALIFIED)->count(),
            PublicServiceRequest::STATUS_CONVERTED => (clone $query)->where('status', PublicServiceRequest::STATUS_CONVERTED)->count(),
            PublicServiceRequest::STATUS_CANCELLED => (clone $query)->where('status', PublicServiceRequest::STATUS_CANCELLED)->count(),
            'all' => (clone $query)->count(),
        ];
    }

    public function loadForAdminShow(PublicServiceRequest $publicServiceRequest): PublicServiceRequest
    {
        $publicServiceRequest = $publicServiceRequest->load([
            'convertedServiceRequest.client',
            'convertedServiceRequest.vehicle',
            'convertedServiceRequest.publicServiceRequest',
            'convertedBy',
        ]);

        if ($publicServiceRequest->convertedServiceRequest instanceof ServiceRequest) {
            $publicServiceRequest->setRelation(
                'convertedServiceRequest',
                $this->ensureGuestPortalAccess($publicServiceRequest->convertedServiceRequest)
            );
        }

        return $publicServiceRequest;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(PublicServiceRequest $publicServiceRequest, array $data): PublicServiceRequest
    {
        if ($publicServiceRequest->status === PublicServiceRequest::STATUS_CONVERTED && $data['status'] !== PublicServiceRequest::STATUS_CONVERTED) {
            throw ValidationException::withMessages([
                'status' => __('Une demande déjà convertie ne peut pas revenir en arrière.'),
            ]);
        }

        $publicServiceRequest->update([
            'status' => $data['status'],
            'admin_notes' => $data['admin_notes'] ?: null,
        ]);

        return $publicServiceRequest->fresh();
    }

    public function delete(PublicServiceRequest $publicServiceRequest): void
    {
        if ($publicServiceRequest->status === PublicServiceRequest::STATUS_CONVERTED || $publicServiceRequest->converted_service_request_id !== null) {
            throw ValidationException::withMessages([
                'deletion' => __('Cette demande publique est déjà convertie. Supprimez d’abord la prestation liée si elle a été créée par erreur.'),
            ]);
        }

        $publicServiceRequest->delete();
    }

    public function convertToServiceRequest(
        PublicServiceRequest $publicServiceRequest,
        ?User $client,
        ?Vehicle $vehicle,
        User $convertedBy
    ): ServiceRequest {
        if ($publicServiceRequest->status === PublicServiceRequest::STATUS_CONVERTED) {
            throw ValidationException::withMessages([
                'status' => __('Cette demande a déjà été convertie.'),
            ]);
        }

        if ($vehicle !== null && $client === null) {
            throw ValidationException::withMessages([
                'vehicle_id' => __('Choisissez d’abord un client AutoSûr avant de rattacher un véhicule existant.'),
            ]);
        }

        if ($vehicle !== null && $client !== null && $vehicle->user_id !== $client->id) {
            throw ValidationException::withMessages([
                'vehicle_id' => __('Le véhicule sélectionné ne correspond pas au client choisi.'),
            ]);
        }

        return DB::transaction(function () use ($publicServiceRequest, $client, $vehicle, $convertedBy): ServiceRequest {
            $serviceRequest = ServiceRequest::create([
                'user_id' => $client?->id,
                'vehicle_id' => $vehicle?->id,
                'partner_id' => null,
                'public_service_request_id' => $publicServiceRequest->id,
                'public_access_token' => $client === null ? Str::lower(Str::random(48)) : null,
                'public_access_token_expires_at' => $client === null
                    ? now()->addDays($this->publicPortalTokenTtlDays())
                    : null,
                'type_prestation' => ServiceRequest::TYPE_VISITE_TECHNIQUE,
                'description' => $this->buildServiceRequestDescription($publicServiceRequest),
                'amount' => null,
                'status' => ServiceRequest::STATUS_PENDING,
            ]);

            $publicServiceRequest->update([
                'status' => PublicServiceRequest::STATUS_CONVERTED,
                'converted_service_request_id' => $serviceRequest->id,
                'converted_by_user_id' => $convertedBy->id,
            ]);

            return $serviceRequest;
        });
    }

    public function loadGuestServiceRequestByToken(string $token): ServiceRequest
    {
        $serviceRequest = ServiceRequest::query()
            ->with(['publicServiceRequest', 'vehicle', 'partner', 'payments'])
            ->where('public_access_token', $token)
            ->whereNull('user_id')
            ->whereNotNull('public_access_token_expires_at')
            ->where('public_access_token_expires_at', '>', now())
            ->first();

        if (! $serviceRequest instanceof ServiceRequest || ! $serviceRequest->publicServiceRequest instanceof PublicServiceRequest) {
            throw (new ModelNotFoundException())->setModel(ServiceRequest::class, [$token]);
        }

        return $serviceRequest;
    }

    public function ensureGuestPortalAccess(ServiceRequest $serviceRequest): ServiceRequest
    {
        if (! $serviceRequest->isGuestRequest()) {
            return $serviceRequest;
        }

        if ($serviceRequest->hasPublicAccess()) {
            return $serviceRequest;
        }

        $serviceRequest->forceFill([
            'public_access_token' => Str::lower(Str::random(48)),
            'public_access_token_expires_at' => now()->addDays($this->publicPortalTokenTtlDays()),
        ])->save();

        return $serviceRequest->fresh(['publicServiceRequest', 'vehicle', 'partner', 'payments']);
    }

    private function buildServiceRequestDescription(PublicServiceRequest $publicServiceRequest): string
    {
        $pickupModeLabel = match ($publicServiceRequest->pickup_mode) {
            PublicServiceRequest::PICKUP_DROPOFF => __('Le client souhaite déposer le véhicule.'),
            PublicServiceRequest::PICKUP_AUTOSUR => __('Le client souhaite une récupération du véhicule par AutoSûr.'),
            PublicServiceRequest::PICKUP_CALLBACK => __('Le client souhaite être rappelé avant toute organisation.'),
            default => __('Mode de prise en charge à confirmer.'),
        };

        $lines = array_filter([
            __('Demande publique convertie depuis le site AutoSûr.'),
            __('Nom : :value', ['value' => $publicServiceRequest->full_name]),
            __('Téléphone : :value', ['value' => $publicServiceRequest->phone]),
            $publicServiceRequest->email ? __('Email : :value', ['value' => $publicServiceRequest->email]) : null,
            __('Immatriculation : :value', ['value' => $publicServiceRequest->immatriculation]),
            ($publicServiceRequest->vehicle_make || $publicServiceRequest->vehicle_model)
                ? __('Véhicule : :make :model', [
                    'make' => trim((string) $publicServiceRequest->vehicle_make),
                    'model' => trim((string) $publicServiceRequest->vehicle_model),
                ])
                : null,
            __('Créneau souhaité : :date à :time', [
                'date' => $publicServiceRequest->requested_date?->format('d/m/Y') ?? '—',
                'time' => $publicServiceRequest->requested_time?->format('H:i') ?? '—',
            ]),
            $pickupModeLabel,
            $publicServiceRequest->pickup_address ? __('Adresse de récupération : :value', ['value' => $publicServiceRequest->pickup_address]) : null,
            $publicServiceRequest->notes ? __('Note du demandeur : :value', ['value' => $publicServiceRequest->notes]) : null,
            $publicServiceRequest->admin_notes ? __('Note interne : :value', ['value' => $publicServiceRequest->admin_notes]) : null,
        ]);

        return implode("\n\n", $lines);
    }

    private function baseAdminQuery(?string $search = null): Builder
    {
        return PublicServiceRequest::query()
            ->when($search !== null && $search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $innerQuery) use ($search): void {
                    $innerQuery
                        ->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('immatriculation', 'like', "%{$search}%");
                });
            });
    }

    private function publicPortalTokenTtlDays(): int
    {
        return max(1, (int) config('libertas.public_portal_token_ttl_days', 30));
    }
}
