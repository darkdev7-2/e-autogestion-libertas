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
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->renameColumn('user_id', 'client_id');
            $table->renameColumn('type', 'type_notification');

            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->foreignId('document_id')->nullable()->constrained()->nullOnDelete();

            $table->string('canal')->default('email');
            $table->string('statut_envoi')->default('envoyé');
            $table->text('message_brut')->nullable();
            $table->string('code_erreur')->nullable();

            $table->dateTime('date_programmation')->useCurrent();
            $table->dateTime('date_envoi')->nullable();
            $table->string('cree_par')->default('system');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->renameColumn('client_id', 'user_id');
            $table->renameColumn('type_notification', 'type');
            $table->dropForeign(['vehicle_id']);
            $table->dropForeign(['document_id']);
            $table->dropColumn(['vehicle_id', 'document_id', 'canal', 'statut_envoi', 'message_brut', 'code_erreur', 'date_programmation', 'date_envoi', 'cree_par']);
        });
    }
};
