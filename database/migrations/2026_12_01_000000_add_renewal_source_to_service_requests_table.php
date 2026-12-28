<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->unsignedBigInteger('renewal_document_id')->nullable();
            $table->date('renewal_expires_on')->nullable();
            $table->index(['user_id', 'renewal_document_id', 'renewal_expires_on'], 'service_requests_renewal_lookup');
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->dropIndex('service_requests_renewal_lookup');
            $table->dropColumn(['renewal_document_id', 'renewal_expires_on']);
        });
    }
};
