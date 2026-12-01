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
        Schema::create('subscription_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('label');
            $table->text('summary');
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subscription_plan_benefits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->string('label');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['subscription_plan_id', 'kind', 'sort_order'], 'subscription_plan_benefits_plan_kind_sort_index');
        });

        $now = now();

        DB::table('subscription_plans')->insert([
            [
                'code' => 'starter',
                'label' => 'Formule Starter',
                'summary' => 'Votre espace suit vos véhicules, vos pièces essentielles et vos rappels sans engagement.',
                'trial_days' => 0,
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'pro',
                'label' => 'Formule Pro',
                'summary' => 'Votre formule Pro garde une vue plus large sur vos dossiers avec un essai actif dès l’inscription.',
                'trial_days' => 30,
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'enterprise',
                'label' => 'Formule Entreprise',
                'summary' => 'Votre organisation suit la flotte, les responsables et les prochaines actions depuis une vue centralisée.',
                'trial_days' => 0,
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $plans = DB::table('subscription_plans')
            ->pluck('id', 'code');

        $benefits = [
            'starter' => [
                'included' => [
                    'Suivi de vos véhicules depuis un seul espace',
                    'Surveillance des pièces essentielles à renouveler',
                    'Rappels utiles avant les dates importantes',
                ],
                'referral_reward' => [
                    'Mise en avant prioritaire de votre dossier de renouvellement',
                ],
            ],
            'pro' => [
                'included' => [
                    'Vue élargie sur vos véhicules et leurs échéances',
                    'Priorisation plus nette des urgences et des paiements',
                    'Accompagnement pour passer à un usage plus structuré',
                ],
                'referral_reward' => [
                    'Extension ponctuelle de vos avantages Pro après validation du parrainage',
                    'Traitement prioritaire sur la prochaine demande de support client',
                ],
            ],
            'enterprise' => [
                'included' => [
                    'Lecture centralisée de plusieurs véhicules',
                    'Coordination entre responsables et suivi partagé',
                    'Parcours dédié pour les besoins flotte et démo',
                ],
                'referral_reward' => [
                    'Point de contact renforcé pour les besoins flotte après parrainage validé',
                ],
            ],
        ];

        $rows = [];

        foreach ($benefits as $code => $kinds) {
            $planId = $plans[$code] ?? null;

            if ($planId === null) {
                continue;
            }

            foreach ($kinds as $kind => $labels) {
                foreach ($labels as $index => $label) {
                    $rows[] = [
                        'subscription_plan_id' => $planId,
                        'kind' => $kind,
                        'label' => $label,
                        'sort_order' => $index + 1,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        if ($rows !== []) {
            DB::table('subscription_plan_benefits')->insert($rows);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_plan_benefits');
        Schema::dropIfExists('subscription_plans');
    }
};
