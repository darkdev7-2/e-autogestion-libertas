<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';

const props = defineProps({
    vehicle: { type: Object, default: null },
});

const formElement = ref(null);
const title = computed(() => props.vehicle ? 'Modifier le véhicule' : 'Ajouter un véhicule');
const form = useForm({
    brand: props.vehicle?.brand ?? '',
    model: props.vehicle?.model ?? '',
    registration_number: props.vehicle?.registrationNumber ?? '',
    insurance_expiry: props.vehicle?.insuranceExpiry ?? '',
    tvm_due_at: props.vehicle?.tvmDueAt ?? '',
    inspection_due_at: props.vehicle?.inspectionDueAt ?? '',
});

const identificationFields = [
    { name: 'brand', label: 'Marque', maxLength: 100 },
    { name: 'model', label: 'Modèle', maxLength: 100 },
    { name: 'registration_number', label: 'Immatriculation', maxLength: 50 },
];

const deadlineFields = [
    { name: 'insurance_expiry', label: 'Assurance' },
    { name: 'tvm_due_at', label: 'TVM' },
    { name: 'inspection_due_at', label: 'Visite technique' },
];

function submit() {
    const options = {
        onError: (errors) => nextTick(() => {
            const firstInvalidField = Object.keys(errors)[0];
            formElement.value?.elements.namedItem(firstInvalidField)?.focus();
        }),
    };

    if (props.vehicle) {
        form.patch(route('vehicles.update', props.vehicle.id), options);
    } else {
        form.post(route('vehicles.store'), options);
    }
}
</script>

<template>
    <Head :title="title" />

    <AuthenticatedLayout lang="fr">
        <template #header>
            <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                {{ title }}
            </h1>
        </template>

        <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            <Link
                :href="route('vehicles.index')"
                class="inline-flex min-h-11 items-center rounded text-sm font-semibold text-green-800 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700 dark:text-green-300"
            >
                Retour à Mes véhicules
            </Link>

            <form
                ref="formElement"
                class="mt-3 rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800 sm:p-7"
                @submit.prevent="submit"
            >
                <fieldset class="min-w-0">
                    <legend class="text-lg font-semibold text-gray-900 dark:text-gray-100">Identification</legend>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div v-for="field in identificationFields" :key="field.name" class="min-w-0">
                            <InputLabel :for="field.name" :value="field.label" />
                            <TextInput
                                :id="field.name"
                                v-model="form[field.name]"
                                :name="field.name"
                                type="text"
                                :maxlength="field.maxLength"
                                required
                                class="mt-1 block min-h-11 w-full"
                                :aria-invalid="Boolean(form.errors[field.name])"
                                :aria-describedby="form.errors[field.name] ? `${field.name}-error` : undefined"
                            />
                            <InputError :id="`${field.name}-error`" :message="form.errors[field.name]" class="mt-2" />
                        </div>
                    </div>
                </fieldset>

                <fieldset class="mt-7 min-w-0" aria-describedby="vehicle-deadline-help">
                    <legend class="text-lg font-semibold text-gray-900 dark:text-gray-100">Échéances</legend>
                    <p id="vehicle-deadline-help" class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                        Laissez une date vide si vous ne la connaissez pas.
                    </p>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div v-for="field in deadlineFields" :key="field.name" class="min-w-0">
                            <InputLabel :for="field.name" :value="field.label" />
                            <TextInput
                                :id="field.name"
                                v-model="form[field.name]"
                                :name="field.name"
                                type="date"
                                class="mt-1 block min-h-11 min-w-0 w-full"
                                :aria-invalid="Boolean(form.errors[field.name])"
                                :aria-describedby="form.errors[field.name] ? `${field.name}-error` : undefined"
                            />
                            <InputError :id="`${field.name}-error`" :message="form.errors[field.name]" class="mt-2" />
                        </div>
                    </div>
                </fieldset>

                <div class="mt-7 border-t border-gray-200 pt-5 dark:border-gray-700">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-green-700 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-700 disabled:opacity-60 sm:w-auto"
                    >
                        {{ form.processing ? 'Enregistrement…' : (vehicle ? 'Enregistrer les modifications' : 'Ajouter le véhicule') }}
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
