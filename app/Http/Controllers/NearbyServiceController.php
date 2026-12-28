<?php

namespace App\Http\Controllers;

use App\Models\ServiceLocation;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NearbyServiceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate($this->filterRules());

        return view('public.nearby.index', [
            'filters' => $filters,
            'locations' => $this->matchingLocations($filters)->orderBy('name')->orderBy('id')->paginate(12)->withQueryString(),
            'distances' => null,
        ]);
    }

    public function nearest(Request $request): View|JsonResponse
    {
        $validator = Validator::make($request->all(), $this->filterRules() + [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();
        $locations = $this->matchingLocations($data)->whereNotNull(['latitude', 'longitude'])
            ->orderBy('id')->get();

        $nearest = $locations->map(fn (ServiceLocation $location): array => [
            'location' => $location,
            'distance' => $this->kilometers((float) $data['latitude'], (float) $data['longitude'], $location),
        ])->sortBy('distance')->take(12);

        return view('public.nearby.results', [
            'locations' => $nearest->pluck('location'),
            'distances' => $nearest->pluck('distance', 'location.id'),
        ]);
    }

    private function filterRules(): array
    {
        return [
            'zone' => ['nullable', 'string', 'max:120'],
            'service' => ['nullable', 'string', Rule::in(ServiceLocation::SERVICES)],
            'vehicule' => ['nullable', 'string', Rule::in(array_keys(Vehicle::TYPES))],
        ];
    }

    private function matchingLocations(array $filters): Builder
    {
        $service = $filters['service'] ?? null;
        $vehicle = $filters['vehicule'] ?? null;

        return ServiceLocation::query()->published()->with('offerings')
            ->when(filled($filters['zone'] ?? null), function (Builder $query) use ($filters): void {
                $zone = '%'.$filters['zone'].'%';
                $query->where(fn (Builder $area) => $area->whereLike('commune', $zone)->orWhereLike('neighborhood', $zone));
            })
            ->whereHas('offerings', fn (Builder $offering) => $offering
                ->when($service !== null, fn (Builder $query) => $query->where('service', $service))
                ->when($vehicle !== null, fn (Builder $query) => $query->where('vehicle_type', $vehicle)));
    }

    private function kilometers(float $latitude, float $longitude, ServiceLocation $location): float
    {
        $latitudeDelta = deg2rad($location->latitude - $latitude);
        $longitudeDelta = deg2rad($location->longitude - $longitude);
        $arc = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($location->latitude)) * sin($longitudeDelta / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($arc)));
    }
}
