<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVehicleRequest;
use App\Http\Requests\UpdateVehicleRequest;
use App\Http\Requests\VehicleIndexRequest;
use App\Models\Vehicle;
use App\Services\VehicleService;
use Illuminate\Http\RedirectResponse;

class VehicleController extends Controller
{
    public function __construct(private readonly VehicleService $vehicleService) {}

    public function index(VehicleIndexRequest $request): \Illuminate\Contracts\View\View|\Illuminate\Http\Response
    {
        $this->authorize('viewAny', Vehicle::class);

        $user = $request->user();
        $vehicles = $this->vehicleService->paginateForIndex($user, $request->validated());

        if ($user->isBackofficeUser()) {
            return view('admin.vehicles.index', compact('vehicles'));
        }

        return view('vehicles.index', compact('vehicles'));
    }

    public function create(): \Illuminate\Contracts\View\View
    {
        $this->authorize('create', Vehicle::class);

        $clients = auth()->user()->isBackofficeUser()
            ? $this->vehicleService->getClientsForAdmin()
            : collect();

        if (auth()->user()->isBackofficeUser()) {
            return view('admin.vehicles.create', compact('clients'));
        }

        return view('vehicles.create', compact('clients'));
    }

    public function store(StoreVehicleRequest $request): RedirectResponse
    {
        $this->authorize('create', Vehicle::class);

        $vehicle = $this->vehicleService->createForActor($request->validated(), $request->user());

        return redirect()->route('vehicles.show', $vehicle)
            ->with('success', __('Véhicule ajouté avec succès.'));
    }

    public function show(Vehicle $vehicle): \Illuminate\Contracts\View\View
    {
        $this->authorize('view', $vehicle);

        $vehicle = $this->vehicleService->loadForShow($vehicle);

        $availablePartners = [];

        if (auth()->user()->isBackofficeUser()) {
            $availablePartners = $this->vehicleService->getPartnersForAdmin();
            return view('admin.vehicles.show', compact('vehicle', 'availablePartners'));
        }

        return view('vehicles.show', compact('vehicle', 'availablePartners'));
    }

    public function edit(Vehicle $vehicle): \Illuminate\Contracts\View\View
    {
        $this->authorize('update', $vehicle);

        if (auth()->user()->isBackofficeUser()) {
            $clients = $this->vehicleService->getClientsForAdmin();
            return view('admin.vehicles.edit', compact('vehicle', 'clients'));
        }

        return view('vehicles.edit', compact('vehicle'));
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $this->authorize('update', $vehicle);

        $this->vehicleService->update($vehicle, $request->validated(), auth()->user());

        return redirect()->route('vehicles.index')
            ->with('success', __('Véhicule mis à jour avec succès.'));
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        $this->authorize('delete', $vehicle);

        $this->vehicleService->archive($vehicle);

        return redirect()->route('vehicles.index')
            ->with('success', __('Véhicule archivé avec succès.'));
    }

    public function export(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->authorize('export', Vehicle::class);

        $fileName = 'vehicules_' . date('Y-m-d_H-i') . '.csv';
        $headers  = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename=' . $fileName,
            'Pragma'              => 'public',
            'Cache-Control'       => 'must-revalidate',
        ];

        $vehicles = $this->vehicleService->getExportVehicles();

        return response()->stream(function () use ($vehicles) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8

            fputcsv($handle, [
                'ID',
                __('Immatriculation'),
                __('Marque'),
                __('Modèle'),
                __('Année'),
                __('Type'),
                __('Statut'),
                __('Propriétaire'),
                __('Châssis'),
                __('Date ajout'),
            ], ';');

            foreach ($vehicles as $vehicle) {
                fputcsv($handle, [
                    $vehicle->id,
                    $vehicle->immatriculation,
                    $vehicle->make,
                    $vehicle->model,
                    $vehicle->year,
                    $vehicle->type_vehicule,
                    $vehicle->statut,
                    $vehicle->user->name ?? 'N/A',
                    $vehicle->numero_chassis,
                    $vehicle->created_at->format('d/m/Y H:i'),
                ], ';');
            }

            fclose($handle);
        }, 200, $headers);
    }
}
