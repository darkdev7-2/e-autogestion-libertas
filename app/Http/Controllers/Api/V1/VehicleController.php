<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Validator;

class VehicleController extends BaseController
{
    /**
     * Display a listing of the resource.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            $vehicles = Vehicle::with('users:id,name,email')->paginate(15);
        } else {
            $vehicles = $user->vehicles()->with('documents')->get();
        }

        return $this->sendResponse($vehicles, 'Vehicles retrieved successfully.');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $input = $request->all();

        $validator = Validator::make($input, [
            'immatriculation' => 'required|unique:vehicles,immatriculation',
            'marque' => 'required',
            'modele' => 'required',
            'type' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Error.', $validator->errors()->toArray(), 422);
        }

        $vehicle = Vehicle::create($input);

        // Attach to user if relationship exists
        $request->user()->vehicles()->attach($vehicle->id, ['relation_type' => 'owner']);

        return $this->sendResponse($vehicle, 'Vehicle created successfully.');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        $vehicle = Vehicle::with('documents')->find($id);

        if (is_null($vehicle)) {
            return $this->sendError('Vehicle not found.');
        }

        // Basic authorization check
        $user = auth()->user();
        if ($user->role !== 'admin' && !$user->vehicles->contains($vehicle->id)) {
            return $this->sendError('Unauthorised.', [], 403);
        }

        return $this->sendResponse($vehicle, 'Vehicle retrieved successfully.');
    }
}
