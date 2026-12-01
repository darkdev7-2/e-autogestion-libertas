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
        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('plan');
            $table->string('status')->default('active');
            $table->string('source')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['plan', 'status']);
        });

        $now = now();

        $existingClients = DB::table('users')
            ->where('role', 'client')
            ->whereNull('deleted_at')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('subscriptions')
                    ->whereColumn('subscriptions.user_id', 'users.id');
            })
            ->select('id')
            ->get()
            ->map(fn (object $user): array => [
                'user_id' => $user->id,
                'plan' => 'starter',
                'status' => 'active',
                'source' => 'legacy_backfill',
                'started_at' => $now,
                'activated_at' => $now,
                'trial_ends_at' => null,
                'ends_at' => null,
                'metadata' => json_encode(['backfilled' => true], JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        if ($existingClients !== []) {
            DB::table('subscriptions')->insert($existingClients);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
