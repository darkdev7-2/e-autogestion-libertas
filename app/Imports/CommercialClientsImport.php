<?php

namespace App\Imports;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Row;

class CommercialClientsImport implements OnEachRow, SkipsEmptyRows, WithHeadingRow, WithMultipleSheets
{
    public const MAX_ROWS = 100;

    private const COLUMNS = [
        'last_name' => 'Nom',
        'first_names' => 'Prénoms',
        'email' => 'Email',
        'phone' => 'Téléphone',
        'city' => 'Ville',
        'address' => 'Adresse',
        'type_vehicule' => 'Type de véhicule',
        'make' => 'Marque',
        'model' => 'Modèle',
        'immatriculation' => 'Immatriculation',
        'year' => 'Année',
        'vin' => 'Numéro de châssis',
    ];

    public array $rows = [];

    public static function headings(): array
    {
        return array_values(self::COLUMNS);
    }

    public function sheets(): array
    {
        return [0 => $this];
    }

    public function onRow(Row $row): void
    {
        if (count($this->rows) >= self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => __('client_import.too_many_rows', ['count' => self::MAX_ROWS])]);
        }

        // Formatted text preserves phone numbers and plates shown with leading zeros.
        $data = $row->toArray();
        $columns = array_map(fn (string $heading) => Str::slug($heading, '_'), self::COLUMNS);
        if ($this->rows === []) {
            $required = array_intersect_key($columns, array_flip(['last_name', 'first_names', 'phone', 'type_vehicule', 'make', 'model', 'immatriculation']));
            if (array_diff($required, array_keys($data)) !== []) {
                throw ValidationException::withMessages(['file' => __('client_import.invalid_headers')]);
            }
        }

        $details = [];
        foreach ($columns as $field => $heading) {
            $value = $data[$heading] ?? null;
            $details[$field] = is_scalar($value) ? (string) $value : null;
        }

        $this->rows[$row->getIndex()] = $details;
    }
}
