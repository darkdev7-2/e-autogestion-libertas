<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('commercial_code', 24)->nullable()->unique();
        });

        Schema::create('commercial_attributions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('commercial_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('source', 16);
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commercial_attributions');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['commercial_code']);
            $table->dropColumn('commercial_code');
        });
    }
};
