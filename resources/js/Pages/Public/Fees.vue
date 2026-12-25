<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    services: {
        type: Object,
        required: true,
    },
    starterVehicleLimit: {
        type: Number,
        required: true,
    },
});

const formatNumber = new Intl.NumberFormat('fr-FR');
</script>

<template>
    <Head title="Tarifs" />

    <PublicLayout>
        <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <header class="mb-8 sm:mb-10">
                <h1 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">
                    Tarifs des démarches
                </h1>
            </header>

            <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                <section aria-labelledby="service-fees-title" class="rounded-xl border border-gray-200 bg-white">
                    <h2 id="service-fees-title" class="px-5 py-4 text-lg font-semibold text-gray-900 sm:px-6">
                        Frais de service
                    </h2>

                    <ul class="divide-y divide-gray-200 border-y border-gray-200">
                        <li
                            v-for="(service, key) in services"
                            :key="key"
                            class="flex flex-col gap-1 px-5 py-4 sm:flex-row sm:items-start sm:justify-between sm:gap-6 sm:px-6"
                        >
                            <span class="font-medium text-gray-900">{{ service.label }}</span>
                            <div class="sm:shrink-0 sm:text-right">
                                <div class="whitespace-nowrap font-semibold tabular-nums text-green-800">
                                    {{ formatNumber.format(service.fee) }} F CFA
                                </div>
                                <p v-if="service.additionalCost" class="mt-1 text-sm text-gray-600">
                                    {{ service.additionalCost }} en plus
                                </p>
                            </div>
                        </li>
                    </ul>

                    <p class="px-5 py-4 text-sm text-gray-600 sm:px-6">
                        Pour la TVM, le montant de la taxe est distinct des frais de formalités.
                    </p>
                </section>

                <section aria-labelledby="starter-title" class="rounded-xl border border-green-200 bg-green-50 p-5 sm:p-6">
                    <h2 id="starter-title" class="text-lg font-semibold text-gray-900">Pack Starter</h2>
                    <p class="mt-3 text-2xl font-bold tracking-tight text-green-900">
                        {{ formatNumber.format(starterVehicleLimit) }} véhicules inclus
                    </p>
                </section>
            </div>
        </div>
    </PublicLayout>
</template>
