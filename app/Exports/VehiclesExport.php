<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class VehiclesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        return $this->data;
    }

    public function headings(): array
    {
        return [
            'Immatriculation',
            'Marque',
            'Modèle',
            'Propriétaire',
            'Documents Associés'
        ];
    }

    public function map($vehicle): array
    {
        return [
            $vehicle->immatriculation,
            $vehicle->brand,
            $vehicle->model,
            $vehicle->user->name ?? 'N/A',
            $vehicle->documents->count(),
        ];
    }
}
