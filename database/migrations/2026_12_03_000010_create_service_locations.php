<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_locations', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 140);
            $table->string('commune', 100);
            $table->string('neighborhood', 100)->nullable();
            $table->string('address', 240);
            $table->string('phone', 32);
            $table->text('opening_hours')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->index(['is_published', 'commune']);
        });

        Schema::create('service_location_offerings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('service_location_id')->constrained()->cascadeOnDelete();
            $table->string('service', 24);
            $table->string('vehicle_type', 16);
            $table->unique(['service_location_id', 'service', 'vehicle_type'], 'service_location_offerings_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_location_offerings');
        Schema::dropIfExists('service_locations');
    }
};
