<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public const COLUMNS = [
        'vehicles.id',
        'vehicles.brand',
        'vehicles.model',
        'vehicles.registration_number',
        'vehicles.insurance_expiry',
        'vehicles.tvm_due_at',
        'vehicles.inspection_due_at',
    ];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'brand' => $this->brand,
            'model' => $this->model,
            'registrationNumber' => $this->registration_number,
            'insuranceExpiry' => $this->insurance_expiry?->toDateString(),
            'tvmDueAt' => $this->tvm_due_at?->toDateString(),
            'inspectionDueAt' => $this->inspection_due_at?->toDateString(),
        ];
    }
}
