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
        Schema::table('documents', function (Blueprint $table) {
            $table->index('status'); // For 'valid', 'archived' queries
            $table->index('expiry_date'); // For sorting/filtering by date
            // user_id and vehicle_id are already indexed via foreign keys
        });

        Schema::table('echeances', function (Blueprint $table) {
            $table->index(['client_id', 'statut']); // Composite for frequently used filter
            $table->index('date_echeance'); // For range queries
            $table->index('statut');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('role'); // For counting 'client'
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['expiry_date']);
        });

        Schema::table('echeances', function (Blueprint $table) {
            $table->dropIndex('echeances_client_id_statut_index'); // Laravel default naming might vary, checking exact drop isn't strict for this context but good practice
            $table->dropIndex(['date_echeance']);
            $table->dropIndex(['statut']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
        });
    }
};
