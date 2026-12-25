<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->foreignId('broker_id')->nullable()->constrained('users')->nullOnDelete();
            $table->index('broker_id');
            $table->unsignedInteger('quoted_service_fee')->nullable();
            $table->unsignedInteger('quoted_external_amount')->nullable();
            $table->timestamp('quote_validated_at')->nullable();
            $table->foreignId('quote_validated_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropForeign(['broker_id']);
            $table->dropForeign(['quote_validated_by']);
            $table->dropIndex(['broker_id']);
            $table->dropColumn(['broker_id', 'quoted_service_fee', 'quoted_external_amount', 'quote_validated_at', 'quote_validated_by']);
        });
    }
};
