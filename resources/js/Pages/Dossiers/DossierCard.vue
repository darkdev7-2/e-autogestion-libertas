<script setup>
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    mode: { type: String, required: true },
    dossier: { type: Object, required: true },
    brokers: { type: Array, required: true },
});

const assignment = useForm({ broker_id: props.dossier.brokerId ?? '' });
const quote = useForm({ external_amount: props.dossier.quote?.externalAmount ?? '' });
const progress = useForm({ status: '' });

const statusLabels = {
    pending: 'En attente',
    in_progress: 'En cours',
    completed: 'Terminée',
    cancelled: 'Annulée',
};

const amountFormatter = new Intl.NumberFormat('fr-BJ');
const amount = (value) => `${amountFormatter.format(value)} F CFA`;

const fieldStyle = 'block w-full rounded-md border border-gray-400 bg-white px-3 py-2 text-gray-900 focus-visible:ring-2 focus-visible:ring-green-700 dark:border-gray-500 dark:bg-gray-900 dark:text-white';
const buttonStyle = 'w-fit rounded-md bg-green-700 px-4 py-2 font-semibold text-white hover:bg-green-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700 disabled:opacity-60';

function saveStatus() {
    progress.patch(route('dossiers.broker.status', props.dossier.id), {
        preserveScroll: true,
        onSuccess: () => progress.reset(),
    });
}
</script>

<template>
    <article class="rounded-lg border border-gray-200 bg-white p-5 text-gray-900 dark:border-gray-700 dark:bg-gray-800 dark:text-white sm:p-6">
        <header class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-lg font-semibold">{{ dossier.label }}</h2>
            <p class="rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-800 dark:bg-gray-700 dark:text-gray-100">
                {{ statusLabels[dossier.status] ?? 'Statut inconnu' }}
            </p>
        </header>

        <p v-if="dossier.vehicle" class="mt-2 break-words text-sm text-gray-700 dark:text-gray-200">
            {{ dossier.vehicle.brand }} {{ dossier.vehicle.model }} · {{ dossier.vehicle.registration }}
        </p>
        <p v-if="dossier.description" class="mt-2 whitespace-pre-line break-words text-sm text-gray-700 dark:text-gray-200">
            {{ dossier.description }}
        </p>

        <div v-if="mode !== 'broker'" class="mt-5 border-t border-gray-200 pt-4 dark:border-gray-600">
            <h3 class="font-semibold">Montant de la démarche</h3>
            <dl v-if="dossier.quote" class="mt-3 max-w-md space-y-2 text-sm">
                <div class="flex flex-wrap justify-between gap-2">
                    <dt>Frais de service</dt>
                    <dd>{{ amount(dossier.quote.fee) }}</dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2">
                    <dt>{{ dossier.quote.externalLabel }}</dt>
                    <dd>{{ amount(dossier.quote.externalAmount) }}</dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 border-t border-gray-200 pt-2 font-semibold dark:border-gray-600">
                    <dt>Total validé</dt>
                    <dd>{{ amount(dossier.quote.total) }}</dd>
                </div>
            </dl>
            <p v-else class="mt-2 text-sm text-gray-700 dark:text-gray-200">En attente de validation.</p>
        </div>

        <div v-if="mode === 'admin'" class="mt-5 grid gap-5 border-t border-gray-200 pt-5 dark:border-gray-600 sm:grid-cols-2">
            <form v-if="brokers.length" class="space-y-2" @submit.prevent="assignment.patch(route('dossiers.admin.assign', dossier.id), { preserveScroll: true })">
                <label :for="`broker-${dossier.id}`" class="block text-sm font-semibold">Courtier affecté</label>
                <select
                    :id="`broker-${dossier.id}`"
                    v-model="assignment.broker_id"
                    :class="fieldStyle"
                    :aria-invalid="Boolean(assignment.errors.broker_id)"
                    :aria-describedby="assignment.errors.broker_id ? `broker-error-${dossier.id}` : undefined"
                    required
                >
                    <option value="" disabled>Choisir un courtier</option>
                    <option v-for="broker in brokers" :key="broker.id" :value="broker.id">{{ broker.name }}</option>
                </select>
                <p v-if="assignment.errors.broker_id" :id="`broker-error-${dossier.id}`" role="alert" class="text-sm text-red-800 dark:text-red-300">
                    {{ assignment.errors.broker_id }}
                </p>
                <button :class="buttonStyle" :disabled="assignment.processing || !assignment.broker_id">Affecter</button>
                <p v-if="assignment.recentlySuccessful" role="status" class="text-sm text-green-800 dark:text-green-300">Affectation enregistrée.</p>
            </form>
            <p v-else class="text-sm text-gray-700 dark:text-gray-200">Aucun compte courtier actif disponible.</p>

            <form v-if="dossier.pricing" class="space-y-2" @submit.prevent="quote.patch(route('dossiers.admin.quote', dossier.id), { preserveScroll: true })">
                <label :for="`external-${dossier.id}`" class="block text-sm font-semibold">
                    {{ dossier.pricing.additionalCost ?? 'Montant externe' }} (F CFA)
                </label>
                <input
                    :id="`external-${dossier.id}`"
                    v-model="quote.external_amount"
                    type="number"
                    inputmode="numeric"
                    min="0"
                    :max="dossier.pricing.maxExternalAmount"
                    step="1"
                    required
                    :class="fieldStyle"
                    :aria-invalid="Boolean(quote.errors.external_amount)"
                    :aria-describedby="quote.errors.external_amount ? `external-help-${dossier.id} external-error-${dossier.id}` : `external-help-${dossier.id}`"
                />
                <p :id="`external-help-${dossier.id}`" class="text-sm text-gray-700 dark:text-gray-200">
                    Le total inclut {{ amount(dossier.pricing.fee) }} de frais de service.
                </p>
                <p v-if="quote.errors.external_amount" :id="`external-error-${dossier.id}`" role="alert" class="text-sm text-red-800 dark:text-red-300">
                    {{ quote.errors.external_amount }}
                </p>
                <button :class="buttonStyle" :disabled="quote.processing">Valider le montant</button>
                <p v-if="quote.recentlySuccessful" role="status" class="text-sm text-green-800 dark:text-green-300">Montant validé.</p>
            </form>
        </div>

        <form v-if="mode === 'broker' && dossier.availableStatuses.length" class="mt-5 max-w-sm space-y-2 border-t border-gray-200 pt-5 dark:border-gray-600" @submit.prevent="saveStatus">
            <label :for="`status-${dossier.id}`" class="block text-sm font-semibold">Nouveau statut</label>
            <select
                :id="`status-${dossier.id}`"
                v-model="progress.status"
                :class="fieldStyle"
                :aria-invalid="Boolean(progress.errors.status)"
                :aria-describedby="progress.errors.status ? `status-error-${dossier.id}` : undefined"
                required
            >
                <option value="" disabled>Choisir un statut</option>
                <option v-for="status in dossier.availableStatuses" :key="status" :value="status">{{ statusLabels[status] }}</option>
            </select>
            <p v-if="progress.errors.status" :id="`status-error-${dossier.id}`" role="alert" class="text-sm text-red-800 dark:text-red-300">
                {{ progress.errors.status }}
            </p>
            <button :class="buttonStyle" :disabled="progress.processing || !progress.status">Mettre à jour</button>
        </form>
        <p v-if="progress.recentlySuccessful" role="status" class="mt-3 text-sm text-green-800 dark:text-green-300">Statut enregistré.</p>
    </article>
</template>
