<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_fees', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('label', 160);
            $table->string('request_type', 32);
            $table->unsignedInteger('fee');
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::table('service_requests', function (Blueprint $table): void {
            $table->string('quote_tariff_label', 160)->nullable();
        });

        $fees = [
            ['code' => 'tvm', 'label' => 'Formalités liées à la TVM', 'request_type' => 'tvm', 'fee' => 1000],
            ['code' => 'insurance_renewal', 'label' => 'Renouvellement de l’assurance', 'request_type' => 'assurance', 'fee' => 1000],
            ['code' => 'inspection_appointment', 'label' => 'Prise de rendez-vous pour la visite technique', 'request_type' => 'visite_technique', 'fee' => 1000],
            ['code' => 'inspection_transport', 'label' => 'Déplacement du véhicule pour la visite technique', 'request_type' => 'visite_technique', 'fee' => 5000],
        ];

        $now = now();
        DB::table('service_fees')->insert(array_map(fn (array $fee) => [
            ...$fee, 'is_published' => true, 'created_at' => $now, 'updated_at' => $now,
        ], $fees));

        foreach ($fees as $fee) {
            DB::table('service_requests')->where('quote_tariff', $fee['code'])
                ->update(['quote_tariff_label' => $fee['label']]);
        }
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->dropColumn('quote_tariff_label');
        });

        Schema::dropIfExists('service_fees');
    }
};
