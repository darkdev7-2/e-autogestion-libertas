<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorisation gérée par Policy dans le controller
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'make' => Str::squish((string) $this->input('make', '')),
            'model' => Str::squish((string) $this->input('model', '')),
            'immatriculation' => strtoupper(Str::squish((string) $this->input('immatriculation', ''))),
            'vin' => strtoupper(trim((string) $this->input('vin', ''))),
            'type_vehicule' => Str::lower(trim((string) $this->input('type_vehicule', ''))),
            'statut' => Str::lower(trim((string) $this->input('statut', ''))),
        ]);
    }

    public function rules(): array
    {
        $userId = ($this->user()?->isBackofficeUser() ?? false) && $this->filled('user_id')
            ? (int) $this->input('user_id')
            : $this->user()?->id;

        return [
            'make'           => ['required', 'string', 'min:2', 'max:120'],
            'model'          => ['required', 'string', 'min:2', 'max:120'],
            'year'           => ['nullable', 'integer', 'min:1980', 'max:' . (date('Y') + 1)],
            'immatriculation' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9]([A-Za-z0-9\-\. ]*[A-Za-z0-9])?$/',
                Rule::unique('vehicles')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'vin'            => ['nullable', 'string', 'max:120'],
            'type_vehicule'  => ['required', 'in:auto,moto,tricycle,camion'],
            'statut'         => ['required', 'in:actif,archive'],
            'user_id'        => ['sometimes', 'integer', Rule::exists('users', 'id')->withoutTrashed()],
        ];
    }

    public function messages(): array
    {
        return [
            'immatriculation.regex'  => 'Format d\'immatriculation invalide. Caractères autorisés : lettres, chiffres, tirets, espaces, points.',
            'immatriculation.unique' => 'Ce véhicule est déjà enregistré pour ce propriétaire.',
        ];
    }
}
