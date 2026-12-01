<?php

namespace Database\Factories;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    public function definition(): array
    {
        return [
            'user_id' => \App\Models\User::factory(),
            'immatriculation' => 'BZ' . $this->faker->numberBetween(1000, 9999),
            'numero_chassis' => $this->faker->uuid,
            'make' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2020,
            'type_vehicule' => 'auto',
            'statut' => 'actif',
        ];
    }
}
