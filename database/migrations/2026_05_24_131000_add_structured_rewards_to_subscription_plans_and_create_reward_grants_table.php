<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table): void {
            if (! Schema::hasColumn('subscription_plans', 'referral_plan_code')) {
                $table->string('referral_plan_code')->nullable()->after('is_active');
            }

            if (! Schema::hasColumn('subscription_plans', 'referral_plan_days')) {
                $table->unsignedSmallInteger('referral_plan_days')->default(0)->after('referral_plan_code');
            }

            if (! Schema::hasColumn('subscription_plans', 'referral_support_priority_days')) {
                $table->unsignedSmallInteger('referral_support_priority_days')->default(0)->after('referral_plan_days');
            }
        });

        if (! Schema::hasTable('subscription_reward_grants')) {
            Schema::create('subscription_reward_grants', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('parrainage_id')->nullable()->constrained('parrainages')->nullOnDelete();
                $table->string('type');
                $table->string('label');
                $table->json('metadata')->nullable();
                $table->dateTime('granted_at');
                $table->dateTime('starts_at');
                $table->dateTime('ends_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'type', 'ends_at'], 'subscription_reward_grants_user_type_ends_index');
            });
        }

        DB::table('subscription_plans')
            ->where('code', 'starter')
            ->update([
                'referral_plan_code' => 'pro',
                'referral_plan_days' => 7,
                'referral_support_priority_days' => 7,
            ]);

        DB::table('subscription_plans')
            ->where('code', 'pro')
            ->update([
                'referral_plan_code' => null,
                'referral_plan_days' => 0,
                'referral_support_priority_days' => 14,
            ]);

        DB::table('subscription_plans')
            ->where('code', 'enterprise')
            ->update([
                'referral_plan_code' => null,
                'referral_plan_days' => 0,
                'referral_support_priority_days' => 21,
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_reward_grants');

        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->dropColumn([
                'referral_plan_code',
                'referral_plan_days',
                'referral_support_priority_days',
            ]);
        });
    }
};
