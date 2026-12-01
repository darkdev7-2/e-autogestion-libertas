<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('parrainages', function (Blueprint $table): void {
            $table->json('reward_snapshot')->nullable()->after('reward_awarded');
            $table->timestamp('reward_granted_at')->nullable()->after('date_validation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('parrainages', function (Blueprint $table): void {
            $table->dropColumn(['reward_snapshot', 'reward_granted_at']);
        });
    }
};
