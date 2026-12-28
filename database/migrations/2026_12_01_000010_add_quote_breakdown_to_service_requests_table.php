<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->string('quote_tariff', 40)->nullable();
            $table->unsignedInteger('quote_service_fee')->nullable();
            $table->unsignedInteger('quote_external_amount')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->dropColumn(['quote_tariff', 'quote_service_fee', 'quote_external_amount']);
        });
    }
};
