<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commercial_client_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('commercial_id')->constrained('users')->restrictOnDelete();
            $table->string('last_name', 120);
            $table->string('first_names', 120);
            $table->string('email')->nullable();
            $table->string('phone', 20);
            $table->string('city', 100)->nullable();
            $table->string('address')->nullable();
            $table->string('type_vehicule', 16);
            $table->string('make', 120);
            $table->string('model', 120);
            $table->string('immatriculation', 20);
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('vin', 120)->nullable();
            $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->index();
            $table->timestamps();
            $table->index(['commercial_id', 'approved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commercial_client_submissions');
    }
};
