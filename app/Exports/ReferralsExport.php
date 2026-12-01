<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class ReferralsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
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
            'Date Inscription',
            'Parrain',
            'Filleul',
            'Code Utilisé',
            'Statut',
            'Récompense Attribuée',
            'Date Validation'
        ];
    }

    public function map($referral): array
    {
        return [
            $referral->created_at->format('d/m/Y'),
            $referral->parrain->name ?? 'N/A',
            $referral->filleul->name ?? 'N/A',
            $referral->code_parrainage,
            $referral->statut,
            $referral->reward_awarded ? 'Oui' : 'Non',
            $referral->date_validation ? $referral->date_validation->format('d/m/Y') : '-'
        ];
    }
}
