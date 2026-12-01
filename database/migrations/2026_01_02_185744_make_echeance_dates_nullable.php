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
        Schema::table('echeances', function (Blueprint $table) {
            $table->dateTime('type_rappel_1')->nullable()->change();
            $table->dateTime('type_rappel_2')->nullable()->change();
            $table->dateTime('type_rappel_3')->nullable()->change();
            $table->dateTime('type_rappel_4')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('echeances', function (Blueprint $table) {
            $table->dateTime('type_rappel_1')->nullable(false)->change();
            $table->dateTime('type_rappel_2')->nullable(false)->change();
            $table->dateTime('type_rappel_3')->nullable(false)->change();
            $table->dateTime('type_rappel_4')->nullable(false)->change();
        });
    }
};
