<?php

namespace App\Services;

use App\Models\Echeance;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VehicleService
{
    /**
     * @param array<string, mixed> $filters
     */
    public function paginateForIndex(User $actor, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = Vehicle::query()->with(['user', 'documents', 'reminders']);

        if ($actor->hasAppRole('partner')) {
            return $this->paginateAssignedForPartner($actor, $filters, $perPage);
        }

        if (!$actor->isBackofficeUser()) {
            return $query
                ->where('user_id', $actor->id)
                ->latest()
                ->paginate($perPage);
        }

        $search = $filters['search'] ?? null;
        $normalized = $search !== null ? preg_replace('/[^a-zA-Z0-9]/', '', $search) : null;

        $query
            ->when($search !== null && $search !== '', function (Builder $vehicleQuery) use ($search, $normalized): void {
                $vehicleQuery->where(function (Builder $searchQuery) use ($search, $normalized): void {
                    $searchQuery
                        ->where('make', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $ownerQuery) => $ownerQuery->where('name', 'like', "%{$search}%"));

                    if ($normalized !== null && $normalized !== '') {
                        $searchQuery->orWhereRaw(
                            "REPLACE(REPLACE(immatriculation, '-', ''), ' ', '') LIKE ?",
                            ["%{$normalized}%"]
                        );
                    }
                });
            })
            ->when(!empty($filters['type_vehicule']), function (Builder $vehicleQuery) use ($filters): void {
                $vehicleQuery->where('type_vehicule', $filters['type_vehicule']);
            })
            ->when(!empty($filters['status']), function (Builder $vehicleQuery) use ($filters): void {
                $vehicleQuery->where('statut', $filters['status']);
            });

        return $query->latest()->paginate($perPage);
    }

    /**
     * Crée un véhicule pour un utilisateur donné.
     *
     * @param array<string, mixed> $validated
     */
    public function create(array $validated, int $userId): Vehicle
    {
        $validated         = $this->mapVin($validated);
        $validated['user_id'] = $userId;

        return Vehicle::create($validated);
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function createForActor(array $validated, User $actor): Vehicle
    {
        $userId = $actor->isBackofficeUser() && !empty($validated['user_id'])
            ? (int) $validated['user_id']
            : (int) $actor->id;

        return $this->create($validated, $userId);
    }

    /**
     * Met à jour un véhicule. Applique les restrictions selon le rôle de l'acteur.
     *
     * @param array<string, mixed> $validated
     */
    public function update(Vehicle $vehicle, array $validated, User $actor): Vehicle
    {
        // Un client ne peut pas changer l'immatriculation
        if (!$actor->isBackofficeUser()) {
            unset($validated['immatriculation']);
        }

        $validated = $this->mapVin($validated, $vehicle, $actor);

        $vehicle->update($validated);

        if ($vehicle->wasChanged('immatriculation')) {
            Log::warning("[Audit] Immatriculation changée — Véhicule#{$vehicle->id} par Admin#{$actor->id}.");
        }

        Log::info("Véhicule#{$vehicle->id} mis à jour par User#{$actor->id}.");

        return $vehicle;
    }

    /**
     * Archive un véhicule (jamais de suppression définitive) et annule ses échéances.
     */
    public function archive(Vehicle $vehicle): void
    {
        DB::transaction(function () use ($vehicle) {
            $vehicle->update(['statut' => 'archive']);
            Echeance::where('vehicle_id', $vehicle->id)->update(['statut' => 'annulé']);
        });
    }

    public function loadForShow(Vehicle $vehicle): Vehicle
    {
        return $vehicle->load([
            'user',
            'documents' => fn ($query) => $query->latest(),
            'reminders' => fn ($query) => $query->orderBy('due_date', 'asc'),
            'serviceRequests' => fn ($query) => $query->with('partner')->latest(),
        ]);
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function paginateAssignedForPartner(User $partner, array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $query = $partner->assignedVehicles()
            ->with(['user', 'documents', 'reminders', 'serviceRequests'])
            ->select('vehicles.*');

        $search = $filters['search'] ?? null;
        $normalized = $search !== null ? preg_replace('/[^a-zA-Z0-9]/', '', $search) : null;

        $query
            ->when($search !== null && $search !== '', function (Builder $vehicleQuery) use ($search, $normalized): void {
                $vehicleQuery->where(function (Builder $searchQuery) use ($search, $normalized): void {
                    $searchQuery
                        ->where('make', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $ownerQuery) => $ownerQuery->where('name', 'like', "%{$search}%"));

                    if ($normalized !== null && $normalized !== '') {
                        $searchQuery->orWhereRaw(
                            "REPLACE(REPLACE(immatriculation, '-', ''), ' ', '') LIKE ?",
                            ["%{$normalized}%"]
                        );
                    }
                });
            })
            ->when(!empty($filters['type_vehicule']), function (Builder $vehicleQuery) use ($filters): void {
                $vehicleQuery->where('type_vehicule', $filters['type_vehicule']);
            })
            ->when(!empty($filters['status']), function (Builder $vehicleQuery) use ($filters): void {
                $vehicleQuery->where('statut', $filters['status']);
            });

        return $query->latest()->paginate($perPage);
    }

    public function getClientsForAdmin(): Collection
    {
        return User::query()->where('role', 'client')->get();
    }

    public function getPartnersForAdmin(): Collection
    {
        return User::query()->where('role', 'partner')->get();
    }

    public function getExportVehicles(): Collection
    {
        return Vehicle::query()->with('user')->get();
    }

    public function assignPartner(Vehicle $vehicle, int $partnerId): bool
    {
        return DB::transaction(function () use ($vehicle, $partnerId): bool {
            $alreadyAssigned = $vehicle->partners()
                ->where('users.id', $partnerId)
                ->exists();

            if ($alreadyAssigned) {
                return false;
            }

            $vehicle->partners()->attach($partnerId);

            return true;
        });
    }

    public function revokePartner(Vehicle $vehicle, int $partnerId): void
    {
        DB::transaction(function () use ($vehicle, $partnerId): void {
            $vehicle->partners()->detach($partnerId);
        });
    }

    /**
     * Mappe le champ 'vin' vers 'numero_chassis'.
     * Seul l'admin peut modifier le numéro de châssis d'un véhicule existant.
     *
     * @param array<string, mixed> $validated
     * @return array<string, mixed>
     */
    private function mapVin(array $validated, ?Vehicle $vehicle = null, ?User $actor = null): array
    {
        if (!isset($validated['vin'])) {
            return $validated;
        }

        // Modification sur un véhicule existant : seul l'admin peut changer le châssis
        if ($vehicle !== null && $actor !== null && !$actor->hasAppRole('admin')) {
            unset($validated['vin']);
            return $validated;
        }

        $validated['numero_chassis'] = $validated['vin'];
        unset($validated['vin']);

        return $validated;
    }
}
