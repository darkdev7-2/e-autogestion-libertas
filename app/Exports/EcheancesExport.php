<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class EcheancesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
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
            'Client',
            'Véhicule',
            'Type Document',
            'Date Début',
            'Date Expiration',
            'Jours Restants',
            'Statut'
        ];
    }

    public function map($document): array
    {
        return [
            $document->user->name ?? 'N/A',
            $document->vehicle->immatriculation ?? 'N/A',
            $document->type_document ?? 'N/A',
            $document->start_date ? $document->start_date->format('d/m/Y') : '-',
            $document->expiry_date ? $document->expiry_date->format('d/m/Y') : '-',
            $document->expiry_date ? now()->diffInDays($document->expiry_date, false) : '-',
            $document->status,
        ];
    }
}
