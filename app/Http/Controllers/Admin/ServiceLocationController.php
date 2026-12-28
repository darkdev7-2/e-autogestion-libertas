<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveServiceLocationRequest;
use App\Models\ServiceLocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ServiceLocationController extends Controller
{
    public function index(): View
    {
        return view('admin.service-locations.index', [
            'locations' => ServiceLocation::query()->with('offerings')->orderBy('name')->orderBy('id')
                ->paginate(config('libertas.admin_list_per_page')),
        ]);
    }

    public function create(): View
    {
        return view('admin.service-locations.form', ['location' => new ServiceLocation]);
    }

    public function store(SaveServiceLocationRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $location = ServiceLocation::create($request->safe()->except('services'));
            $this->replaceOfferings($location, $request->validated('services'));
        });

        return $this->saved();
    }

    public function edit(ServiceLocation $location): View
    {
        return view('admin.service-locations.form', ['location' => $location->load('offerings')]);
    }

    public function update(SaveServiceLocationRequest $request, ServiceLocation $location): RedirectResponse|Response
    {
        DB::transaction(function () use ($request, $location): void {
            $locked = ServiceLocation::query()->lockForUpdate()->findOrFail($location->id);
            $locked->update($request->safe()->except('services'));
            $this->replaceOfferings($locked, $request->validated('services'));
        }, 3);

        return $this->respondToAdminEdit($request, $this->saved());
    }

    public function destroy(ServiceLocation $location): RedirectResponse
    {
        $location->delete();

        return redirect()->route('admin.service-locations.index')->with('success', __('nearby.deleted'));
    }

    private function replaceOfferings(ServiceLocation $location, array $services): void
    {
        $location->offerings()->delete();
        foreach ($services as $service => $vehicleTypes) {
            $location->offerings()->createMany(array_map(
                fn (string $type): array => ['service' => $service, 'vehicle_type' => $type],
                array_unique($vehicleTypes),
            ));
        }
    }

    private function saved(): RedirectResponse
    {
        return redirect()->route('admin.service-locations.index')->with('success', __('nearby.saved'));
    }
}
