<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_refund_reconciliations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('refunded_amount');
            $table->string('evidence', 160);
            $table->timestamps();
            $table->index(['payment_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_refund_reconciliations');
    }
};
