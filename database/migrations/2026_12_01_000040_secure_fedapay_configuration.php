<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $keys = ['mode', 'enabled', 'public_key', 'secret_key', 'webhook_secret'];
        $legacyKeys = array_map(fn (string $key) => 'payment.fedapay.'.$key, $keys);
        $legacy = DB::table('settings')->whereIn('key', $legacyKeys)->pluck('value', 'key');
        $environment = ($legacy['payment.fedapay.mode'] ?? config('services.fedapay.environment')) === 'live' ? 'live' : 'sandbox';

        $hasLegacyIndex = Schema::hasIndex('payments', 'payments_gateway_transaction_id_unique');
        Schema::table('payments', function (Blueprint $table) use ($hasLegacyIndex): void {
            $table->string('gateway_environment', 8)->nullable();
            if ($hasLegacyIndex) {
                $table->dropUnique('payments_gateway_transaction_id_unique');
            }
            $table->unique(['gateway', 'gateway_environment', 'gateway_transaction_id'], 'payments_gateway_environment_transaction_unique');
        });

        DB::table('payments')->where('gateway', 'fedapay')->update(['gateway_environment' => $environment]);

        if ($legacy->isNotEmpty()) {
            $profile = [];
            foreach (['public_key', 'secret_key', 'webhook_secret'] as $field) {
                if (filled($legacy['payment.fedapay.'.$field] ?? null)) {
                    $profile[$field] = $legacy['payment.fedapay.'.$field];
                }
            }

            DB::transaction(function () use ($legacy, $legacyKeys, $environment, $profile): void {
                DB::table('settings')->insertOrIgnore([
                    'key' => 'payment.fedapay.configuration',
                    'group' => 'payment',
                    'type' => 'encrypted',
                    'value' => Crypt::encryptString(json_encode([
                        'environment' => $environment,
                        'enabled' => isset($legacy['payment.fedapay.enabled']) ? (bool) $legacy['payment.fedapay.enabled'] : null,
                        'profiles' => [$environment => $profile],
                    ], JSON_THROW_ON_ERROR)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('settings')->whereIn('key', $legacyKeys)->delete();
            });

            foreach ($legacyKeys as $key) {
                Cache::forget('setting.'.$key);
            }
        }
    }

    public function down(): void
    {
        $hasSharedIds = DB::table('payments')->select('gateway_transaction_id')
            ->whereNotNull('gateway_transaction_id')
            ->groupBy('gateway_transaction_id')->havingRaw('COUNT(*) > 1')->exists();
        if ($hasSharedIds) {
            throw new \RuntimeException('Le retour arrière exige des identifiants de paiement uniques tous environnements confondus.');
        }

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique('payments_gateway_environment_transaction_unique');
            $table->dropColumn('gateway_environment');
            $table->unique('gateway_transaction_id');
        });
        // Keep credentials encrypted during a rollback.
    }
};
