<?php

namespace Database\Factories;

use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;

class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'user_id' => \App\Models\User::factory(),
            'vehicle_id' => \App\Models\Vehicle::factory(),
            'type' => 'assurance',
            'file_path' => 'documents/fake.pdf',
            'expiry_date' => now()->addYear(),
            'status' => 'valid',
        ];
    }
}
