<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();
            $table->timestamp('phone_verified_at')->nullable();
            // Legacy numbers are checked at lookup. New registrations also have a database uniqueness constraint.
            $table->string('client_phone_key', 20)->nullable()->unique();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNull('email')->exists()) {
            throw new RuntimeException('Renseignez les adresses manquantes avant de rétablir la contrainte.');
        }
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['client_phone_key']);
            $table->dropColumn(['client_phone_key', 'phone_verified_at']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
