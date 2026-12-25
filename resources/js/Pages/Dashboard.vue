<script setup>
import VehicleCard from '@/Components/VehicleCard.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    vehicles: {
        type: Array,
        required: true,
    },
});

const page = usePage();
const hasClientAccess = computed(() => page.props.auth.user.role === 'client' && page.props.auth.user.status === 'active');
</script>

<template>
    <Head title="Tableau de bord" />

    <AuthenticatedLayout lang="fr">
        <template #header>
            <h1
                class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200"
            >
                Tableau de bord
            </h1>
        </template>

        <section aria-labelledby="vehicle-heading" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                <h2 id="vehicle-heading" class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                    Mes véhicules
                </h2>
                <Link
                    v-if="hasClientAccess && vehicles.length"
                    :href="route('vehicles.index')"
                    class="inline-flex min-h-11 items-center rounded text-sm font-semibold text-green-800 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700 dark:text-green-300"
                >
                    Gérer mes véhicules
                </Link>
            </div>

            <ul v-if="vehicles.length" class="grid gap-5 md:grid-cols-2">
                <li v-for="vehicle in vehicles" :key="vehicle.id" class="min-w-0">
                    <VehicleCard :vehicle="vehicle" :owner-name="page.props.auth.user.name" />
                </li>
            </ul>

            <div v-else class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <p class="text-gray-600 dark:text-gray-300">Aucun véhicule enregistré.</p>
                <Link
                    v-if="hasClientAccess"
                    :href="route('vehicles.create')"
                    class="mt-4 inline-flex min-h-11 items-center rounded-md bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700"
                >
                    Ajouter un véhicule
                </Link>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
