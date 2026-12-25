<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveVehicleRequest extends FormRequest
{
    public const PLATE_UNAVAILABLE = 'Cette immatriculation est indisponible.';

    public function authorize(): bool
    {
        return $this->user()->isActive() && $this->user()->role === 'client';
    }

    public function rules(): array
    {
        $plate = Rule::unique('vehicles', 'registration_number');

        if ($this->route('vehicle') !== null) {
            $ownedVehicle = $this->user()->vehicles()->findOrFail($this->route('vehicle'), ['vehicles.id']);
            $plate->ignore($ownedVehicle);
        }

        $deadline = ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'];

        return [
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'registration_number' => ['bail', 'required', 'string', 'max:50', $plate],
            'insurance_expiry' => $deadline,
            'tvm_due_at' => $deadline,
            'inspection_due_at' => $deadline,
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Renseignez le champ « :attribute ».',
            'string' => 'Le champ « :attribute » doit contenir du texte.',
            'max.string' => 'Le champ « :attribute » ne doit pas dépasser :max caractères.',
            'registration_number.unique' => self::PLATE_UNAVAILABLE,
            'date_format' => 'Indiquez une date valide pour le champ « :attribute ».',
            'after_or_equal' => 'Indiquez une date valide pour le champ « :attribute ».',
        ];
    }

    public function attributes(): array
    {
        return [
            'brand' => 'Marque',
            'model' => 'Modèle',
            'registration_number' => 'Immatriculation',
            'insurance_expiry' => 'Échéance d’assurance',
            'tvm_due_at' => 'Échéance de la TVM',
            'inspection_due_at' => 'Échéance de la visite technique',
        ];
    }
}
