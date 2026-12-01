<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_requests') && ! Schema::hasColumn('service_requests', 'deleted_at')) {
            Schema::table('service_requests', function (Blueprint $table): void {
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('public_service_requests') && ! Schema::hasColumn('public_service_requests', 'deleted_at')) {
            Schema::table('public_service_requests', function (Blueprint $table): void {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('service_requests') && Schema::hasColumn('service_requests', 'deleted_at')) {
            Schema::table('service_requests', function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasTable('public_service_requests') && Schema::hasColumn('public_service_requests', 'deleted_at')) {
            Schema::table('public_service_requests', function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }
    }
};
