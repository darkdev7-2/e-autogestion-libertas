<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // Section 11.5 Requirements
            $table->string('reference')->unique()->after('id')->comment('Internal Ref (PAY-...)');
            $table->string('currency')->default('XOF')->after('amount');
            $table->string('channel')->nullable()->after('status')->comment('momo, card, ussd'); // Replaces or complements payment_method
            $table->timestamp('paid_at')->nullable()->after('updated_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['reference', 'currency', 'channel', 'paid_at']);
        });
    }
};
