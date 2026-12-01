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
        Schema::table('echeances', function (Blueprint $table) {
            $table->index(['statut', 'date_echeance']); // Compound index for KPI queries
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->index('created_at'); // For timeline filtering
            $table->index('statut_envoi'); // For status counts
            $table->index('client_id'); // For client history
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('echeances', function (Blueprint $table) {
            $table->dropIndex(['statut', 'date_echeance']);
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['statut_envoi']);
            $table->dropIndex(['client_id']);
        });
    }
};
