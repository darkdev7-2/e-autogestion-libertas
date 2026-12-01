<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->renameColumn('vin', 'numero_chassis');
            $table->enum('type_vehicule', ['auto', 'moto', 'tricycle', 'camion'])->default('auto');
            $table->enum('statut', ['actif', 'archive'])->default('actif');
            $table->dropUnique(['immatriculation']);
            $table->unique(['user_id', 'immatriculation']);
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'immatriculation']);
            $table->unique('immatriculation');
            $table->dropColumn(['type_vehicule', 'statut']);
            $table->renameColumn('numero_chassis', 'vin');
        });
    }
};
