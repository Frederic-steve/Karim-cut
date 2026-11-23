<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Check, Clock, MapPin, Scissors, Store } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { formatCurrency } from '@/utils/currency';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcField from '@/Components/KcField.vue';
import KcInput from '@/Components/KcInput.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcStepper from '@/Components/KcStepper.vue';

const props = defineProps({
    prestataire: Object,
    services: Array,
    employes: Array,
});

const errorMessage = ref(null);

const form = useForm({
    service_id: '',
    employee_id: '',
    date_rendez_vous: '',
    frais_deplacement: 0,
    adresse_rendez_vous: '',
});

const selectedService = computed(() => (props.services ?? []).find((service) => String(service.id) === String(form.service_id)) ?? null);

const totalEstimate = computed(() => Number(selectedService?.prix || 0) + Number(form.frais_deplacement || 0));

/**
 * Employe selectionne dans le parcours.
 */
const selectedEmploye = computed(() => (props.employes ?? []).find((employe) => String(employe.id) === String(form.employee_id)) ?? null);

/**
 * Employes du salon qui peuvent realiser la prestation choisie (spec §8).
 *
 * Un employe sans restriction declaree peut realiser toutes les prestations
 * du salon : il reste donc propose apres le changement de prestation.
 */
const employesAutorises = computed(() => {
    const liste = props.employes ?? [];

    if (!selectedService.value) {
        return [];
    }

    return liste.filter((employe) => employe.toutes_prestations
        || (employe.services ?? []).map(String).includes(String(selectedService.value.id)));
});

/**
 * Un professionnel qui n'accepte pas les deplacements a domicile ne peut pas
 * proposer de prestation a domicile : l'option est desactivee.
 */
function accepteDomicile(service) {
    if (service.type !== 'domicile') {
        return true;
    }

    return Boolean(props.prestataire?.accepte_domicile);
}

const setService = (service) => {
    if (!accepteDomicile(service)) {
        return;
    }

    form.service_id = service.id;
    form.adresse_rendez_vous = '';
    form.frais_deplacement = 0;
    // L'employe choisi peut ne pas etre autorise sur la nouvelle prestation.
    form.employee_id = '';
};

const setEmploye = (employe) => {
    form.employee_id = employe.id;
};

/**
 * Etapes du parcours (spec §13) : prestation, employe, date, lieu,
 * confirmation. L'etape « employe » n'apparait que si le salon en propose.
 */
const steps = computed(() => {
    const liste = [{ label: 'Prestation' }];

    if (employesAutorises.value.length) {
        liste.push({ label: 'Employé' });
    }

    liste.push({ label: 'Date' }, { label: 'Lieu' }, { label: 'Confirmation' });

    return liste;
});

const currentStep = computed(() => {
    if (!selectedService.value) {
        return 0;
    }

    let step = 1;

    if (employesAutorises.value.length) {
        if (!form.employee_id) {
            return step;
        }

        step += 1;
    }

    if (!form.date_rendez_vous) {
        return step;
    }

    step += 1;

    if (selectedService.value.type === 'domicile' && !form.adresse_rendez_vous) {
        return step;
    }

    return step + 1;
});

const submit = () => {
    errorMessage.value = null;

    form.post(route('client.prestataire.reserver.store', props.prestataire.id), {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            errorMessage.value = null;
        },
        onError: () => {
            errorMessage.value = "Votre demande de réservation n'a pas pu être envoyée. Vérifiez les champs signalés puis réessayez.";
        },
    });
};

function firstError(errors, key) {
    const value = errors?.[key];

    if (Array.isArray(value)) {
        return value[0] ?? null;
    }

    return value ?? null;
}
</script>

<template>
    <Head title="Réserver" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace client"
                :title="`Réserver chez ${props.prestataire.nom}`"
                subtitle="Choisissez la prestation, la date et le lieu du rendez-vous : le professionnel vous confirme ensuite."
            >
                <template #actions>
                    <KcButton :href="route('client.prestataire.show', props.prestataire.id)" variant="outline">
                        Retour au profil
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <div class="mb-8 rounded-lg border border-kc-border bg-kc-surface p-5 shadow-card">
                    <KcStepper :steps="steps" :current="currentStep" />
                </div>

                <KcAlert
                    v-if="errorMessage"
                    variant="error"
                    title="Réservation impossible"
                    class="mb-6"
                >
                    {{ errorMessage }}
                </KcAlert>

                <div class="grid gap-6 lg:grid-cols-[0.95fr_1.05fr]">
                    <KcCard title="Choisir une prestation" subtitle="Le tarif et la durée de chaque prestation">
                        <div
                            v-if="props.services && props.services.length"
                            class="space-y-3"
                            role="group"
                            aria-label="Liste des prestations disponibles"
                        >
                            <button
                                v-for="service in props.services"
                                :key="service.id"
                                type="button"
                                :aria-pressed="String(form.service_id) === String(service.id)"
                                :aria-disabled="!accepteDomicile(service) ? 'true' : undefined"
                                class="w-full rounded-lg border p-4 text-left transition focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
                                :class="String(form.service_id) === String(service.id)
                                    ? 'border-kc-accent bg-kc-accent-soft'
                                    : accepteDomicile(service)
                                        ? 'border-kc-border bg-kc-surface hover:border-kc-accent-border'
                                        : 'cursor-not-allowed border-kc-border bg-kc-surface-2 opacity-60'"
                                @click="setService(service)"
                            >
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-sm font-black text-kc-text">{{ service.nom }}</span>
                                    <span class="text-sm font-black text-kc-text">{{ formatCurrency(service.prix) }}</span>
                                </div>
                                <p class="mt-1.5 inline-flex flex-wrap items-center gap-1.5 text-sm text-kc-text-subtle">
                                    <Clock class="h-4 w-4" aria-hidden="true" />
                                    {{ service.duree }} min ·
                                    <Store v-if="service.type !== 'domicile'" class="h-4 w-4" aria-hidden="true" />
                                    <MapPin v-else class="h-4 w-4" aria-hidden="true" />
                                    {{ service.type === 'domicile' ? 'À domicile' : 'Au salon' }}
                                </p>
                                <p
                                    v-if="service.type === 'domicile' && !accepteDomicile(service)"
                                    class="mt-2 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle"
                                >
                                    Déplacements à domicile non proposés
                                </p>
                                <p
                                    v-else-if="String(form.service_id) === String(service.id)"
                                    class="mt-3 inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-[0.12em] text-kc-accent"
                                >
                                    <Check class="h-4 w-4" aria-hidden="true" />
                                    Prestation sélectionnée
                                </p>
                            </button>
                        </div>

                        <KcEmptyState
                            v-else
                            title="Aucune prestation"
                            description="Ce professionnel n'a pas encore publié de prestation disponible."
                        >
                            <template #icon>
                                <Scissors class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>

                        <p v-if="form.errors.service_id" class="mt-3 text-sm text-kc-danger">
                            {{ firstError(form.errors, 'service_id') }}
                        </p>
                    </KcCard>

                    <KcCard title="Votre rendez-vous" subtitle="Date, adresse et total estimé">
                        <form class="space-y-5" @submit.prevent="submit">
                            <fieldset v-if="employesAutorises.length">
                                <legend class="text-sm font-bold text-kc-text">Qui réalise la prestation ?</legend>
                                <p class="mt-1 text-xs text-kc-text-subtle">
                                    Choisissez le collaborateur du salon qui réalisera la prestation.
                                </p>

                                <div class="mt-3 space-y-2" role="group" aria-label="Choix de l’employé">
                                    <button
                                        v-for="employe in employesAutorises"
                                        :key="employe.id"
                                        type="button"
                                        :aria-pressed="String(form.employee_id) === String(employe.id)"
                                        class="flex w-full items-center gap-3 rounded-lg border p-3 text-left transition focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
                                        :class="String(form.employee_id) === String(employe.id)
                                            ? 'border-kc-accent bg-kc-accent-soft'
                                            : 'border-kc-border bg-kc-surface hover:border-kc-accent-border'"
                                        @click="setEmploye(employe)"
                                    >
                                        <img
                                            v-if="employe.photo"
                                            :src="employe.photo"
                                            :alt="`Photo de ${employe.nom}`"
                                            class="h-10 w-10 shrink-0 rounded-full object-cover"
                                        />
                                        <span
                                            v-else
                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-kc-surface-3 text-xs font-black text-kc-text-muted"
                                            aria-hidden="true"
                                        >
                                            {{ employe.nom.slice(0, 2).toUpperCase() }}
                                        </span>

                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm font-black text-kc-text">{{ employe.nom }}</span>
                                            <span class="block text-xs text-kc-text-subtle">{{ employe.poste }}</span>
                                        </span>

                                        <Check
                                            v-if="String(form.employee_id) === String(employe.id)"
                                            class="h-4 w-4 shrink-0 text-kc-accent"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </div>

                                <p v-if="form.errors.employee_id" class="mt-2 text-sm text-kc-danger">
                                    {{ firstError(form.errors, 'employee_id') }}
                                </p>
                            </fieldset>

                            <KcInput
                                id="date_rendez_vous"
                                v-model="form.date_rendez_vous"
                                name="date_rendez_vous"
                                type="date"
                                label="Date du rendez-vous"
                                :error="firstError(form.errors, 'date_rendez_vous')"
                                required
                            />

                            <template v-if="selectedService?.type === 'domicile'">
                                <KcField
                                    label="Adresse du rendez-vous"
                                    for="adresse_rendez_vous"
                                    :error="firstError(form.errors, 'adresse_rendez_vous')"
                                    required
                                >
                                    <textarea
                                        id="adresse_rendez_vous"
                                        v-model="form.adresse_rendez_vous"
                                        name="adresse_rendez_vous"
                                        rows="3"
                                        required
                                        maxlength="500"
                                        placeholder="Quartier, rue, repère…"
                                        class="w-full rounded-lg border-kc-border-strong bg-kc-surface px-4 py-3 text-sm leading-6 text-kc-text shadow-sm outline-none transition placeholder:text-kc-text-faint focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/10"
                                    ></textarea>
                                </KcField>

                                <KcField
                                    label="Frais de déplacement (FCFA)"
                                    for="frais_deplacement"
                                    :error="firstError(form.errors, 'frais_deplacement')"
                                    hint="Par défaut : aucun frais supplémentaire."
                                >
                                    <input
                                        id="frais_deplacement"
                                        v-model.number="form.frais_deplacement"
                                        name="frais_deplacement"
                                        type="number"
                                        min="0"
                                        step="1"
                                        class="w-full rounded-lg border-kc-border-strong bg-kc-surface px-4 py-3 text-sm text-kc-text shadow-sm outline-none transition focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/10"
                                    />
                                </KcField>
                            </template>

                            <div class="rounded-lg bg-stone-950 p-6 text-white shadow-xl shadow-stone-900/10">
                                <p class="text-xs font-bold uppercase tracking-[0.19em] text-amber-300">Total estimé</p>
                                <p class="mt-3 text-3xl font-black leading-none text-white">{{ formatCurrency(totalEstimate) }}</p>
                                <div class="mt-4 space-y-1.5 border-t border-white/15 pt-4 text-sm text-white/75">
                                    <p class="flex items-center justify-between gap-3">
                                        <span>Prestation</span>
                                        <span class="font-bold text-white">{{ formatCurrency(Number(selectedService?.prix || 0)) }}</span>
                                    </p>
                                    <p class="flex items-center justify-between gap-3">
                                        <span>Frais de déplacement</span>
                                        <span class="font-bold text-white">{{ formatCurrency(Number(form.frais_deplacement || 0)) }}</span>
                                    </p>
                                </div>
                                <p v-if="selectedService" class="mt-3 text-xs capitalize text-white/60">
                                    Prestation {{ selectedService.type === 'domicile' ? 'à domicile' : 'au salon' }}<template v-if="selectedEmploye"> · {{ selectedEmploye.nom }}</template>
                                </p>
                            </div>

                            <KcButton
                                type="submit"
                                variant="primary"
                                size="lg"
                                class="w-full"
                                :loading="form.processing"
                                :disabled="form.processing
                                    || !form.service_id
                                    || (employesAutorises.length && !form.employee_id)
                                    || !form.date_rendez_vous
                                    || (selectedService?.type === 'domicile' && !form.adresse_rendez_vous)"
                            >
                                Demander la réservation
                            </KcButton>
                        </form>
                    </KcCard>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
