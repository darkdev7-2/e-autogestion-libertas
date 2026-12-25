<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    vehicle: { type: Object, required: true },
    ownerName: { type: String, default: null },
});

const dateFormatter = new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'long',
    timeZone: 'UTC',
});

const deadlines = [
    { label: 'Assurance', key: 'insuranceExpiry' },
    { label: 'TVM', key: 'tvmDueAt' },
    { label: 'Visite technique', key: 'inspectionDueAt' },
];

const formatDate = (date) => dateFormatter.format(new Date(`${date}T00:00:00Z`));
</script>

<template>
    <article class="h-full rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <header class="border-b border-gray-200 p-5 dark:border-gray-700">
            <h3 class="break-words text-xl font-semibold text-gray-900 dark:text-gray-100">
                {{ vehicle.brand }} {{ vehicle.model }}
            </h3>
            <p class="mt-2 w-fit max-w-full break-words rounded-md bg-green-50 px-2.5 py-1 text-sm font-semibold tracking-wide text-green-800 dark:bg-green-900 dark:text-green-100">
                <span class="sr-only">Immatriculation </span>{{ vehicle.registrationNumber }}
            </p>
            <p v-if="ownerName" class="mt-3 break-words text-sm text-gray-600 dark:text-gray-300">
                Client · {{ ownerName }}
            </p>
        </header>

        <dl class="divide-y divide-gray-100 px-5 py-1 text-sm dark:divide-gray-700">
            <div
                v-for="deadline in deadlines"
                :key="deadline.key"
                class="flex flex-wrap justify-between gap-x-4 gap-y-1 py-3"
            >
                <dt class="text-gray-600 dark:text-gray-300">{{ deadline.label }}</dt>
                <dd v-if="vehicle[deadline.key]" class="font-medium tabular-nums text-gray-900 dark:text-gray-100">
                    <time :datetime="vehicle[deadline.key]">{{ formatDate(vehicle[deadline.key]) }}</time>
                </dd>
                <dd v-else class="text-gray-500 dark:text-gray-400">Non renseignée</dd>
            </div>
        </dl>

        <footer class="border-t border-gray-200 px-5 py-1 dark:border-gray-700">
            <Link
                :href="route('vehicles.edit', vehicle.id)"
                :aria-label="`Modifier le véhicule ${vehicle.registrationNumber}`"
                class="inline-flex min-h-11 items-center rounded text-sm font-semibold text-green-800 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700 dark:text-green-300"
            >
                Modifier
            </Link>
        </footer>
    </article>
</template>
