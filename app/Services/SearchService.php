<?php

namespace App\Services;

use App\Models\Document;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Collection;

class SearchService
{
    /**
     * @return array{
     *     vehicles: Collection<int, Vehicle>,
     *     documents: Collection<int, Document>,
     *     clients: Collection<int, User>
     * }
     */
    public function search(User $user, ?string $query): array
    {
        if ($query === null) {
            return [
                'vehicles' => collect(),
                'documents' => collect(),
                'clients' => collect(),
            ];
        }

        return [
            'vehicles' => $this->searchVehicles($user, $query),
            'documents' => $this->searchDocuments($user, $query),
            'clients' => $this->searchClients($user, $query),
        ];
    }

    /**
     * @return Collection<int, Vehicle>
     */
    private function searchVehicles(User $user, string $query): Collection
    {
        $vehicleQuery = Vehicle::query()
            ->where(function ($builder) use ($query) {
                $builder->where('immatriculation', 'like', "%{$query}%")
                    ->orWhere('make', 'like', "%{$query}%")
                    ->orWhere('model', 'like', "%{$query}%")
                    ->orWhere('numero_chassis', 'like', "%{$query}%");
            });

        if (!$user->isBackofficeUser()) {
            $vehicleQuery->where('user_id', $user->id);
        }

        return $vehicleQuery->take(10)->get();
    }

    /**
     * @return Collection<int, Document>
     */
    private function searchDocuments(User $user, string $query): Collection
    {
        $documentQuery = Document::query()
            ->with('vehicle')
            ->where(function ($builder) use ($query) {
                $builder->where('type', 'like', "%{$query}%")
                    ->orWhere('title', 'like', "%{$query}%");
            });

        if (!$user->isBackofficeUser()) {
            $documentQuery->where('user_id', $user->id);
        }

        return $documentQuery->take(10)->get();
    }

    /**
     * @return Collection<int, User>
     */
    private function searchClients(User $user, string $query): Collection
    {
        if (!$user->isBackofficeUser()) {
            return collect();
        }

        return User::query()
            ->where('role', 'client')
            ->where(function ($builder) use ($query) {
                $builder->where('name', 'like', "%{$query}%")
                    ->orWhere('email', 'like', "%{$query}%")
                    ->orWhere('phone', 'like', "%{$query}%")
                    ->orWhere('id', $query);
            })
            ->take(10)
            ->get();
    }
}
