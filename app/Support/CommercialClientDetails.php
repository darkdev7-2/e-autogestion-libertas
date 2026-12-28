<?php

namespace App\Support;

use App\Models\CommercialClientSubmission;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CommercialClientDetails
{
    public static function normalize(array $details): array
    {
        $details = Arr::only($details, (new CommercialClientSubmission)->getFillable());
        foreach ($details as $field => $value) {
            if (! is_string($value)) {
                continue;
            }

            $value = match ($field) {
                'email', 'type_vehicule' => Str::lower(trim($value)),
                'phone' => (str_starts_with(trim($value), '+') ? '+' : '').preg_replace('/\D+/', '', $value),
                'immatriculation', 'vin' => Str::upper(Str::squish($value)),
                default => Str::squish($value),
            };
            $details[$field] = $value === '' ? null : $value;
        }

        return $details;
    }

    public static function rules(): array
    {
        return [
            'last_name' => ['required', 'string', 'max:120'],
            'first_names' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{8,19}$/'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'type_vehicule' => ['required', Rule::in(array_keys(CommercialClientSubmission::VEHICLE_TYPES))],
            'make' => ['required', 'string', 'min:2', 'max:120'],
            'model' => ['required', 'string', 'min:2', 'max:120'],
            'immatriculation' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9]([A-Za-z0-9\-\. ]*[A-Za-z0-9])?$/'],
            'year' => ['nullable', 'integer', 'min:1980', 'max:'.(now()->year + 1)],
            'vin' => ['nullable', 'string', 'max:120'],
        ];
    }

    public static function attributes(): array
    {
        return [
            'last_name' => __('Nom'), 'first_names' => __('commercial.first_names'), 'type_vehicule' => __('Type de véhicule'),
            'email' => __('E-mail'), 'phone' => __('Téléphone'), 'city' => __('Ville'), 'address' => __('Adresse'),
            'make' => __('Marque'), 'model' => __('Modèle'), 'immatriculation' => __('Immatriculation'),
            'year' => __('Année'), 'vin' => __('Numéro de châssis'),
        ];
    }
}
