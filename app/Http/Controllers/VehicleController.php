<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveVehicleRequest;
use App\Http\Resources\VehicleResource;
use App\Models\User;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class VehicleController extends Controller
{
    public function index(Request $request): Response
    {
        $vehicles = $this->activeClient($request->user())->vehicles()
            ->orderBy('vehicles.id')
            ->get(VehicleResource::COLUMNS);

        return Inertia::render('Vehicles/Index', [
            'vehicles' => VehicleResource::collection($vehicles)->resolve($request),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->activeClient($request->user());

        return Inertia::render('Vehicles/Form', ['vehicle' => null]);
    }

    public function store(SaveVehicleRequest $request): RedirectResponse
    {
        return $this->save(function () use ($request) {
            // Older databases do not enforce uniqueness of clients.user_id.
            $account = User::lockForUpdate()->findOrFail($request->user()->id);
            $this->activeClient($account)->client()->firstOrCreate()->vehicles()->create($request->validated());
        }, 'Véhicule ajouté.');
    }

    public function edit(Request $request, string $vehicle): Response
    {
        $ownedVehicle = $this->activeClient($request->user())->vehicles()->findOrFail($vehicle, VehicleResource::COLUMNS);

        return Inertia::render('Vehicles/Form', [
            'vehicle' => VehicleResource::make($ownedVehicle)->resolve($request),
        ]);
    }

    public function update(SaveVehicleRequest $request, string $vehicle): RedirectResponse
    {
        return $this->save(function () use ($request, $vehicle) {
            $account = User::lockForUpdate()->findOrFail($request->user()->id);
            $ownedVehicle = $this->activeClient($account)->vehicles()->lockForUpdate()->findOrFail($vehicle);
            $ownedVehicle->update($request->validated());
        }, 'Véhicule mis à jour.');
    }

    private function activeClient(User $account): User
    {
        abort_unless($account->isActive() && $account->role === 'client', 403);

        return $account;
    }

    private function save(Closure $write, string $status): RedirectResponse
    {
        try {
            DB::transaction($write, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'registration_number' => SaveVehicleRequest::PLATE_UNAVAILABLE,
            ]);
        }

        return to_route('vehicles.index')->with('status', $status);
    }
}
