<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DossierCard from './DossierCard.vue';

const props = defineProps({
    mode: { type: String, required: true },
    dossiers: { type: Object, required: true },
    brokers: { type: Array, required: true },
});

const headings = {
    admin: 'Gestion des demandes',
    broker: 'Demandes affectées',
    client: 'Mes demandes',
};

const emptyMessages = {
    admin: 'Il n’y a aucune demande de service à traiter.',
    broker: 'Aucune demande ne vous a été affectée.',
    client: 'Vous n’avez encore envoyé aucune demande.',
};
</script>

<template>
    <Head :title="headings[props.mode]" />

    <AuthenticatedLayout>
        <template #header>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">
                {{ headings[mode] }}
            </h1>
        </template>

        <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
            <ul v-if="dossiers.data.length" class="space-y-5">
                <li v-for="dossier in dossiers.data" :key="dossier.id">
                    <DossierCard :dossier="dossier" :mode="mode" :brokers="brokers" />
                </li>
            </ul>

            <p v-else class="rounded-lg border border-gray-200 bg-white px-5 py-6 text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                {{ emptyMessages[mode] }}
            </p>

            <nav v-if="dossiers.last_page > 1" aria-label="Pagination des demandes" class="mt-8 flex flex-wrap items-center gap-4 text-sm">
                <Link v-if="dossiers.prev_page_url" :href="dossiers.prev_page_url" class="font-semibold text-green-800 underline dark:text-green-300">
                    Page précédente
                </Link>
                <span class="text-gray-700 dark:text-gray-200">Page {{ dossiers.current_page }} sur {{ dossiers.last_page }}</span>
                <Link v-if="dossiers.next_page_url" :href="dossiers.next_page_url" class="font-semibold text-green-800 underline dark:text-green-300">
                    Page suivante
                </Link>
            </nav>
        </div>
    </AuthenticatedLayout>
</template>
