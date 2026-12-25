<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    notices: { type: Array, required: true },
});

const dateFormat = new Intl.DateTimeFormat('fr-BJ', { dateStyle: 'long', timeZone: 'UTC' });

function renewalLink(notice) {
    return route('renewals.create', {
        vehicle: notice.vehicleId,
        type: notice.type,
        expiry: notice.expiredOn,
    });
}
</script>

<template>
    <Head title="Notifications" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
            <h1 class="text-3xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
                Notifications
            </h1>
            <p class="mt-2 text-base text-gray-600 dark:text-gray-300">
                Retrouvez les échéances passées de vos véhicules.
            </p>

            <ul v-if="notices.length" class="mt-8 space-y-3" aria-label="Échéances passées">
                <li
                    v-for="notice in notices"
                    :key="`${notice.vehicleId}-${notice.type}-${notice.expiredOn}`"
                    class="flex flex-col gap-4 rounded-lg border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                            {{ notice.document }} · Échéance passée
                        </h2>
                        <p class="mt-1 break-words text-sm text-gray-700 dark:text-gray-300">
                            {{ notice.vehicleName }} ({{ notice.registrationNumber }})
                        </p>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                            Échéance du
                            <time :datetime="notice.expiredOn">
                                {{ dateFormat.format(new Date(`${notice.expiredOn}T00:00:00Z`)) }}
                            </time>
                        </p>
                    </div>

                    <Link
                        :href="renewalLink(notice)"
                        :aria-label="`${notice.requestStatus ? 'Consulter la demande' : 'Renouveler'} · ${notice.document} · ${notice.registrationNumber}`"
                        class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-md px-4 py-2 text-sm font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700"
                        :class="notice.requestStatus
                            ? 'border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700'
                            : 'bg-green-700 text-white hover:bg-green-800'"
                    >
                        {{ notice.requestStatus ? 'Consulter la demande' : 'Renouveler' }}
                    </Link>
                </li>
            </ul>

            <div v-else class="mt-8 rounded-lg border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
                <p class="font-medium text-gray-900 dark:text-gray-100">Aucune échéance passée à afficher.</p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
