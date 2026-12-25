<?php

namespace App\Http\Controllers;

use App\Http\Resources\VehicleResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        if (! $user->isActive() || $user->role !== 'client') {
            return Inertia::render('Dashboard', ['vehicles' => []]);
        }

        $vehicles = $user->vehicles()
            ->orderBy('vehicles.id')
            ->get(VehicleResource::COLUMNS);

        return Inertia::render('Dashboard', [
            'vehicles' => VehicleResource::collection($vehicles)->resolve($request),
        ]);
    }
}
