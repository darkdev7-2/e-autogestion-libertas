<?php

namespace Database\Factories;

use App\Models\PublicServiceRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

class PublicServiceRequestFactory extends Factory
{
    protected $model = PublicServiceRequest::class;

    public function definition(): array
    {
        return [
            'service_type' => PublicServiceRequest::TYPE_VISITE_TECHNIQUE,
            'full_name' => fake()->name(),
            'phone' => fake()->numerify('229########'),
            'email' => fake()->optional()->safeEmail(),
            'immatriculation' => 'BZ-' . fake()->numberBetween(1000, 9999) . '-AA',
            'vehicle_make' => fake()->randomElement(['Toyota', 'Hyundai', 'Suzuki']),
            'vehicle_model' => fake()->randomElement(['Corolla', 'i10', 'Swift']),
            'requested_date' => now()->addWeek()->toDateString(),
            'requested_time' => '09:30',
            'pickup_mode' => PublicServiceRequest::PICKUP_DROPOFF,
            'pickup_address' => null,
            'notes' => fake()->sentence(10),
            'admin_notes' => null,
            'status' => PublicServiceRequest::STATUS_NEW,
            'converted_service_request_id' => null,
            'converted_by_user_id' => null,
        ];
    }
}
