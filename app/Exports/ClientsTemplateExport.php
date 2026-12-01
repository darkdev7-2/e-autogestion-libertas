<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ClientsTemplateExport implements FromArray, WithHeadings
{
    public function array(): array
    {
        return [
            [
                'Nom' => 'Jean Dupont',
                'Email' => 'jean.dupont@example.com',
                'Téléphone' => '+22990000000',
                'Adresse' => 'Rue 123',
                'Ville' => 'Cotonou',
            ],
        ];
    }

    public function headings(): array
    {
        return [
            'Nom',
            'Email',
            'Téléphone',
            'Adresse',
            'Ville',
        ];
    }
}
