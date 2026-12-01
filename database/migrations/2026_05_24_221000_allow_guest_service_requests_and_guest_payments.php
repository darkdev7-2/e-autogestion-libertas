<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->foreignId('public_service_request_id')
                ->nullable()
                ->after('partner_id')
                ->constrained('public_service_requests')
                ->nullOnDelete();
            $table->string('public_access_token', 80)
                ->nullable()
                ->after('public_service_request_id')
                ->unique();
            $table->foreignId('user_id')
                ->nullable()
                ->change();
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignId('user_id')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('public_service_request_id');
            $table->dropUnique('service_requests_public_access_token_unique');
            $table->dropColumn('public_access_token');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignId('user_id')
                ->nullable(false)
                ->change();
        });

        Schema::table('service_requests', function (Blueprint $table): void {
            $table->foreignId('user_id')
                ->nullable(false)
                ->change();
        });
    }
};
