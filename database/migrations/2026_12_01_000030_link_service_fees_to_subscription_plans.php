<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plan_service_fees', function (Blueprint $table): void {
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_fee_id')->constrained()->cascadeOnDelete();
            $table->enum('mode', ['fixed', 'included']);
            $table->unsignedInteger('fee')->nullable();
            $table->primary(['subscription_plan_id', 'service_fee_id']);
        });

        Schema::table('service_requests', function (Blueprint $table): void {
            $table->string('quote_plan_label', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->dropColumn('quote_plan_label');
        });

        Schema::dropIfExists('subscription_plan_service_fees');
    }
};
