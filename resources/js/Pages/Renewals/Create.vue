<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    renewal: { type: Object, required: true },
});

const form = useForm({});
const dateFormat = new Intl.DateTimeFormat('fr-BJ', { dateStyle: 'long', timeZone: 'UTC' });
const feeFormat = new Intl.NumberFormat('fr-BJ');
const statusLabels = {
    pending: 'En attente de validation',
    in_progress: 'En cours de traitement',
    completed: 'Terminée',
    cancelled: 'Annulée',
};

function submit() {
    form.post(route('renewals.store', {
        vehicle: props.renewal.vehicleId,
        type: props.renewal.type,
        expiry: props.renewal.expiredOn,
    }));
}
</script>

<template>
    <Head title="Demande de renouvellement" />

    <AuthenticatedLayout>
        <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
            <Link
                :href="route('notifications.index')"
                class="inline-flex min-h-11 items-center rounded text-sm font-semibold text-green-800 underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700 dark:text-green-300"
            >
                Retour aux notifications
            </Link>

            <h1 class="mt-3 text-3xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
                Demande de renouvellement
            </h1>

            <form
                class="mt-6 rounded-lg border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800 sm:p-7"
                @submit.prevent="submit"
            >
                <dl class="grid gap-5 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="font-medium text-gray-600 dark:text-gray-300">Véhicule</dt>
                        <dd class="mt-1 break-words font-semibold text-gray-900 dark:text-gray-100">
                            {{ renewal.vehicleName }} ({{ renewal.registrationNumber }})
                        </dd>
                    </div>
                    <div>
                        <dt class="font-medium text-gray-600 dark:text-gray-300">Échéance passée</dt>
                        <dd class="mt-1 font-semibold text-gray-900 dark:text-gray-100">
                            {{ renewal.document }} ·
                            <time :datetime="renewal.expiredOn">
                                {{ dateFormat.format(new Date(`${renewal.expiredOn}T00:00:00Z`)) }}
                            </time>
                        </dd>
                    </div>
                    <div>
                        <dt class="font-medium text-gray-600 dark:text-gray-300">Prestation</dt>
                        <dd class="mt-1 font-semibold text-gray-900 dark:text-gray-100">{{ renewal.service }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-gray-600 dark:text-gray-300">Tarif de la prestation</dt>
                        <dd class="mt-1 font-semibold text-gray-900 dark:text-gray-100">
                            {{ feeFormat.format(renewal.fee) }} FCFA<span v-if="renewal.additionalCost"> + {{ renewal.additionalCost }}</span>
                        </dd>
                    </div>
                </dl>

                <div class="mt-6 border-t border-gray-200 pt-5 dark:border-gray-700">
                    <template v-if="renewal.requestStatus">
                        <p
                            role="status"
                            class="rounded-md bg-green-50 px-4 py-3 text-sm font-semibold text-green-900 dark:bg-green-950 dark:text-green-100"
                        >
                            Demande enregistrée. {{ statusLabels[renewal.requestStatus] || '' }}
                        </p>
                        <Link
                            :href="route('dossiers.mine')"
                            class="mt-3 inline-flex min-h-11 items-center rounded text-sm font-semibold text-green-800 underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700 dark:text-green-300"
                        >
                            Voir mes demandes
                        </Link>
                    </template>
                    <template v-else>
                        <p class="text-sm text-gray-700 dark:text-gray-300">
                            Le montant définitif sera validé avant tout paiement.
                        </p>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-md bg-green-700 px-5 py-2 text-sm font-semibold text-white hover:bg-green-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700 disabled:opacity-60 sm:w-auto"
                        >
                            {{ form.processing ? 'Envoi en cours…' : 'Envoyer la demande' }}
                        </button>
                    </template>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
