<?php

namespace App\Exports;

use App\Imports\CommercialClientsImport;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class CommercialClientsTemplateExport implements FromArray, WithColumnFormatting, WithHeadings
{
    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return CommercialClientsImport::headings();
    }

    public function columnFormats(): array
    {
        return ['D' => NumberFormat::FORMAT_TEXT, 'J' => NumberFormat::FORMAT_TEXT, 'L' => NumberFormat::FORMAT_TEXT];
    }
}
