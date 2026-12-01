<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasGateway = Schema::hasColumn('payments', 'gateway');
        $hasGatewayTransactionId = Schema::hasColumn('payments', 'gateway_transaction_id');
        $hasCurrency = Schema::hasColumn('payments', 'currency');
        $hasDescription = Schema::hasColumn('payments', 'description');
        $hasMetadata = Schema::hasColumn('payments', 'metadata');
        $hasPaidAt = Schema::hasColumn('payments', 'paid_at');
        $hasRefundedAt = Schema::hasColumn('payments', 'refunded_at');
        $hasCallbackUrl = Schema::hasColumn('payments', 'callback_url');
        $hasCancelUrl = Schema::hasColumn('payments', 'cancel_url');

        if (
            ! $hasGateway
            || ! $hasGatewayTransactionId
            || ! $hasCurrency
            || ! $hasDescription
            || ! $hasMetadata
            || ! $hasPaidAt
            || ! $hasRefundedAt
            || ! $hasCallbackUrl
            || ! $hasCancelUrl
        ) {
            Schema::table('payments', function (Blueprint $table) use (
                $hasGateway,
                $hasGatewayTransactionId,
                $hasCurrency,
                $hasDescription,
                $hasMetadata,
                $hasPaidAt,
                $hasRefundedAt,
                $hasCallbackUrl,
                $hasCancelUrl
            ) {
                if (! $hasGateway) {
                    $table->string('gateway')->after('transaction_ref')->default('fedapay')
                        ->comment('fedapay | kkiapay | paydunya');
                }

                if (! $hasGatewayTransactionId) {
                    $table->string('gateway_transaction_id')->nullable()->unique()->after('gateway')
                        ->comment('Identifiant de transaction côté passerelle');
                }

                if (! $hasCurrency) {
                    $table->string('currency', 3)->after('gateway_transaction_id')->default('XOF');
                }

                if (! $hasDescription) {
                    $table->string('description')->nullable()->after('currency');
                }

                if (! $hasMetadata) {
                    $table->json('metadata')->nullable()->after('description')
                        ->comment('Payload brut webhook ou données passerelle complémentaires');
                }

                if (! $hasPaidAt) {
                    $table->timestamp('paid_at')->nullable()->after('metadata');
                }

                if (! $hasRefundedAt) {
                    $table->timestamp('refunded_at')->nullable()->after('paid_at');
                }

                if (! $hasCallbackUrl) {
                    $table->string('callback_url')->nullable()->after('refunded_at');
                }

                if (! $hasCancelUrl) {
                    $table->string('cancel_url')->nullable()->after('callback_url');
                }
            });
        }

        if (! $hasGateway && Schema::hasColumn('payments', 'provider')) {
            DB::statement("UPDATE payments SET gateway = provider WHERE provider IS NOT NULL AND provider <> ''");
        }
    }

    public function down(): void
    {
        $columns = array_values(array_filter([
            Schema::hasColumn('payments', 'gateway') ? 'gateway' : null,
            Schema::hasColumn('payments', 'gateway_transaction_id') ? 'gateway_transaction_id' : null,
            Schema::hasColumn('payments', 'description') ? 'description' : null,
            Schema::hasColumn('payments', 'refunded_at') ? 'refunded_at' : null,
            Schema::hasColumn('payments', 'callback_url') ? 'callback_url' : null,
            Schema::hasColumn('payments', 'cancel_url') ? 'cancel_url' : null,
        ]));

        if ($columns !== []) {
            Schema::table('payments', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
