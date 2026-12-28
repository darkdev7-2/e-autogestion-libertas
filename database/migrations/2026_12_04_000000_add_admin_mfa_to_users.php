<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('admin_mfa_secret')->nullable();
            $table->json('admin_mfa_recovery_codes')->nullable();
            $table->unsignedBigInteger('admin_mfa_last_step')->nullable();
            $table->timestamp('admin_mfa_confirmed_at')->nullable();
            $table->string('admin_mfa_activation_hash', 64)->nullable();
            $table->timestamp('admin_mfa_activation_expires_at')->nullable();
            $table->unsignedBigInteger('admin_mfa_version')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'admin_mfa_secret', 'admin_mfa_recovery_codes', 'admin_mfa_last_step', 'admin_mfa_confirmed_at',
                'admin_mfa_activation_hash', 'admin_mfa_activation_expires_at', 'admin_mfa_version',
            ]);
        });
    }
};
