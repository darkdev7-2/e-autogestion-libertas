<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_service_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('service_type')->default('visite_technique');
            $table->string('full_name');
            $table->string('phone', 40);
            $table->string('email')->nullable();
            $table->string('immatriculation', 50);
            $table->string('vehicle_make')->nullable();
            $table->string('vehicle_model')->nullable();
            $table->date('requested_date');
            $table->time('requested_time');
            $table->string('pickup_mode', 40);
            $table->text('pickup_address')->nullable();
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->string('status', 40)->default('new');
            $table->foreignId('converted_service_request_id')->nullable()->constrained('service_requests')->nullOnDelete();
            $table->foreignId('converted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['service_type', 'status']);
            $table->index('requested_date');
            $table->index('phone');
            $table->index('immatriculation');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_service_requests');
    }
};
