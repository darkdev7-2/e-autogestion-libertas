<?php

namespace Database\Factories;

use App\Models\ServiceRequest;
use App\Models\PublicServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ServiceRequestFactory extends Factory
{
    protected $model = ServiceRequest::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'vehicle_id' => null,
            'partner_id' => null,
            'public_service_request_id' => null,
            'public_access_token' => null,
            'public_access_token_expires_at' => null,
            'type_prestation' => fake()->randomElement(ServiceRequest::requestTypes()),
            'description' => fake()->sentence(12),
            'amount' => null,
            'status' => ServiceRequest::STATUS_PENDING,
        ];
    }

    public function guest(): static
    {
        return $this->state(fn (): array => [
            'user_id' => null,
            'public_service_request_id' => PublicServiceRequest::factory(),
            'public_access_token' => Str::lower(Str::random(48)),
            'public_access_token_expires_at' => now()->addDays(30),
        ]);
    }
}
