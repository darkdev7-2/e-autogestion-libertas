<script setup>
import VehicleCard from '@/Components/VehicleCard.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

defineProps({
    vehicles: { type: Array, required: true },
    status: { type: String, default: null },
});

const confirmation = ref(null);

onMounted(() => confirmation.value?.focus());
</script>

<template>
    <Head title="Mes véhicules" />

    <AuthenticatedLayout lang="fr">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                    Mes véhicules
                </h1>
                <Link
                    :href="route('vehicles.create')"
                    class="inline-flex min-h-11 items-center rounded-md bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700"
                >
                    Ajouter un véhicule
                </Link>
            </div>
        </template>

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            <p
                v-if="status"
                ref="confirmation"
                role="status"
                tabindex="-1"
                class="mb-5 rounded-md bg-green-50 px-4 py-3 text-sm font-semibold text-green-900 dark:bg-green-950 dark:text-green-100"
            >
                {{ status }}
            </p>

            <section v-if="vehicles.length" aria-labelledby="registered-vehicles-heading">
                <h2 id="registered-vehicles-heading" class="sr-only">Véhicules enregistrés</h2>
                <ul class="grid gap-5 md:grid-cols-2">
                    <li v-for="vehicle in vehicles" :key="vehicle.id" class="min-w-0">
                        <VehicleCard :vehicle="vehicle" />
                    </li>
                </ul>
            </section>

            <p v-else class="rounded-xl border border-gray-200 bg-white p-5 text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                Aucun véhicule enregistré.
            </p>
        </div>
    </AuthenticatedLayout>
</template>
