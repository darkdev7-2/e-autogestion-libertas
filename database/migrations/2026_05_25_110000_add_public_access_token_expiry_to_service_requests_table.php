<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->timestamp('public_access_token_expires_at')
                ->nullable()
                ->after('public_access_token');
        });

        DB::table('service_requests')
            ->whereNotNull('public_access_token')
            ->update([
                'public_access_token_expires_at' => now()->addDays((int) config('libertas.public_portal_token_ttl_days', 30)),
            ]);
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->dropColumn('public_access_token_expires_at');
        });
    }
};
