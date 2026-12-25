<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->date('renewal_expires_on')->nullable();
            $table->unique(['vehicle_id', 'type', 'renewal_expires_on'], 'service_requests_renewal_unique');
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropUnique('service_requests_renewal_unique');
            $table->dropColumn('renewal_expires_on');
        });
    }
};
