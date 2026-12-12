<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Check, Clock, MapPin, Percent, Scissors, Store, Tag } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { formatCurrency } from '@/utils/currency';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcInput from '@/Components/KcInput.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcStepper from '@/Components/KcStepper.vue';
import KcTextarea from '@/Components/KcTextarea.vue';
import { t } from '@/utils/i18n';

const props = defineProps({
    prestataire: Object,
    services: Array,
    employes: Array,
    /** Promotions du salon, evaluees par le serveur pour le choix courant. */
    promotions: Array,
});

const errorMessage = ref(null);

const form = useForm({
    service_id: '',
    service_variant_id: '',
    employee_id: '',
    date_rendez_vous: '',
    frais_deplacement: 0,
    adresse_rendez_vous: '',
    promotion_id: null,
    promotion_code: '',
});

/**
 * Promotions proposees : la liste initiale vient du serveur, elle est
 * recalculee a chaque changement de prestation ou de date.
 */
const promotions = ref(props.promotions ?? []);
const promotionsEnCours = ref(false);
const codePromotion = ref('');
const erreurCode = ref(null);

const selectedService = computed(() => (props.services ?? []).find((service) => String(service.id) === String(form.service_id)) ?? null);

/**
 * Variantes proposees pour la prestation choisie (spec §7).
 *
 * Une variante porte son propre prix et sa propre duree : le serveur les
 * recalcule au moment de la reservation, le navigateur ne fait qu'afficher
 * l'estimation.
 */
const selectedVariante = computed(() => {
    const variantes = selectedService.value?.variantes ?? [];

    return variantes.find((variante) => String(variante.id) === String(form.service_variant_id)) ?? null;
});

/**
 * Variantes disponibles pour la prestation choisie : la liste provient du
 * serveur (variantes actives uniquement).
 */
const selectedVariantes = computed(() => selectedService.value?.variantes ?? []);

/**
 * Prix de reference : celui de la variante retenue, celui de la prestation
 * quand aucune variante n'est choisie.
 */
const prixPrestation = computed(() => Number(selectedVariante.value?.prix ?? selectedService?.prix ?? 0));

const dureePrestation = computed(() => Number(selectedVariante.value?.duree ?? selectedService?.duree ?? 0));

/**
 * Promotions reellement applicables au choix courant.
 *
 * Les remises annoncees proviennent du serveur : le client ne voit que des
 * reductions que la plateforme recalculera a l'identique.
 */
const promotionsApplicables = computed(() => (promotions.value ?? []).filter((promotion) => promotion.applicable));

/**
 * Promotion retenue par le client.
 */
const promotionChoisie = computed(() => (promotions.value ?? []).find(
    (promotion) => String(promotion.id) === String(form.promotion_id),
) ?? null);

/**
 * Remise annoncee : elle provient du serveur, elle ne se calcule pas ici.
 */
const remiseEstimee = computed(() => Number(promotionChoisie.value?.remise ?? 0));

const totalEstimate = computed(() => Math.max(
    0,
    prixPrestation.value + Number(form.frais_deplacement || 0) - remiseEstimee.value,
));

/**
 * Recalcule la liste des promotions pour la prestation et la date courantes.
 *
 * La liste et les remises sont fournies par le serveur : le navigateur ne
 * decide ni de l'eligibilite, ni du montant de la remise (spec §31).
 */
async function rechargerPromotions(code = null) {
    promotionsEnCours.value = true;

    const parametres = new URLSearchParams();

    if (form.service_id) {
        parametres.set('service_id', String(form.service_id));
    }

    if (form.date_rendez_vous) {
        parametres.set('date_rendez_vous', String(form.date_rendez_vous));
    }

    if (code) {
        parametres.set('code', String(code));
    }

    try {
        const reponse = await fetch(
            `${route('client.prestataire.promotions', props.prestataire.id)}?${parametres.toString()}`,
            {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            },
        );

        if (!reponse.ok) {
            return [];
        }

        const donnees = await reponse.json();

        promotions.value = donnees.promotions ?? [];

        return promotions.value;
    } catch (erreur) {
        // Un echec de chargement ne doit pas empecher la reservation :
        // le client reserves simplement sans promotion.
        promotions.value = [];

        return [];
    } finally {
        promotionsEnCours.value = false;
    }
}

/**
 * Applique une promotion : elle est rejouee par le serveur au moment de la
 * reservation, la remise affichee n'est qu'un affichage.
 */
function appliquerPromotion(promotion) {
    form.promotion_id = promotion.id;
    form.promotion_code = '';
    erreurCode.value = null;
}

/**
 * Retire la promotion retenue.
 */
function retirerPromotion() {
    form.promotion_id = null;
    form.promotion_code = '';
    erreurCode.value = null;
}

/**
 * Applique une promotion saisie par son code.
 */
async function appliquerCode() {
    const code = codePromotion.value.trim();

    if (code === '') {
        return;
    }

    erreurCode.value = null;

    await rechargerPromotions(code);

    const trouvee = (promotions.value ?? []).find(
        (promotion) => String(promotion.code ?? '').toUpperCase() === code.toUpperCase(),
    );

    if (trouvee && trouvee.applicable) {
        form.promotion_id = trouvee.id;
        form.promotion_code = '';
        codePromotion.value = '';
        erreurCode.value = null;

        return;
    }

    // Le code est inconnu ou ne s'applique pas : le client est prevenu, la
    // reservation reste possible sans promotion.
    erreurCode.value = t('pages.client.reservation.promotions.error');
}

// La liste des promotions depend de la prestation et de la date choisies :
// elle est redemandee au serveur a chaque changement.
watch(
    () => [form.service_id, form.date_rendez_vous],
    async () => {
        const liste = await rechargerPromotions();

        // La promotion retenue peut ne plus etre applicable apres le
        // changement : elle est retiree plutot que laissee en place.
        if (form.promotion_id === null) {
            return;
        }

        const retenue = (liste ?? []).find(
            (promotion) => String(promotion.id) === String(form.promotion_id),
        );

        if (!retenue || !retenue.applicable) {
            form.promotion_id = null;
        }
    },
);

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
    // La variante precedente appartient peut-etre a une autre prestation.
    form.service_variant_id = '';
    // L'employe choisi peut ne pas etre autorise sur la nouvelle prestation.
    form.employee_id = '';
    // La promotion retenue vise peut-etre l'ancienne prestation : elle est
    // reevaluee par le serveur apres le changement.
    form.promotion_id = null;
};

/**
 * Selection d'une variante de la prestation courante.
 */
const setVariante = (variante) => {
    form.service_variant_id = variante.id;
};

const setEmploye = (employe) => {
    form.employee_id = employe.id;
};

/**
 * Etapes du parcours (spec §13) : prestation, employe, date, lieu,
 * confirmation. L'etape « employe » n'apparait que si le salon en propose.
 */
const steps = computed(() => {
    const liste = [{ label: t('pages.client.reservation.steps.service') }];

    if (employesAutorises.value.length) {
        liste.push({ label: t('pages.client.reservation.steps.employe') });
    }

    liste.push(
        { label: t('pages.client.reservation.steps.date') },
        { label: t('pages.client.reservation.steps.place') },
        { label: t('pages.client.reservation.steps.confirmation') },
    );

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
            errorMessage.value = t('pages.client.reservation.errors.submit');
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
    <Head :title="t('pages.client.reservation.title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.client.reservation.eyebrow')"
                :title="t('pages.client.reservation.headline', { name: props.prestataire.nom })"
                :subtitle="t('pages.client.reservation.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('client.prestataire.show', props.prestataire.id)" variant="outline">
                        {{ t('pages.client.reservation.back_to_profile') }}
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
                    :title="t('pages.client.reservation.errors.title')"
                    class="mb-6"
                >
                    {{ errorMessage }}
                </KcAlert>

                <div class="grid gap-6 lg:grid-cols-[0.95fr_1.05fr]">
                    <KcCard
                        :title="t('pages.client.reservation.services.title')"
                        :subtitle="t('pages.client.reservation.services.subtitle')"
                    >
                        <div
                            v-if="props.services && props.services.length"
                            class="space-y-3"
                            role="group"
                            :aria-label="t('pages.client.reservation.services.aria_label')"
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
                                    {{ service.duree }} {{ t('pages.client.reservation.services.duration_unit') }} ·
                                    <Store v-if="service.type !== 'domicile'" class="h-4 w-4" aria-hidden="true" />
                                    <MapPin v-else class="h-4 w-4" aria-hidden="true" />
                                    {{ service.type === 'domicile'
                                        ? t('pages.client.reservation.services.at_home')
                                        : t('pages.client.reservation.services.at_salon') }}
                                </p>
                                <p v-if="service.categorie" class="mt-1.5 inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                    <Tag class="h-3.5 w-3.5" aria-hidden="true" />
                                    {{ service.categorie }}
                                </p>
                                <p v-if="service.variantes?.length" class="mt-1.5 text-xs text-kc-text-subtle">
                                    {{ t('pages.client.reservation.services.variants_title') }} :
                                    {{ service.variantes.map((variante) => variante.nom).join(' · ') }}
                                </p>
                                <p
                                    v-if="service.type === 'domicile' && !accepteDomicile(service)"
                                    class="mt-2 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle"
                                >
                                    {{ t('pages.client.reservation.services.home_unavailable') }}
                                </p>
                                <p
                                    v-else-if="String(form.service_id) === String(service.id)"
                                    class="mt-3 inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-[0.12em] text-kc-accent"
                                >
                                    <Check class="h-4 w-4" aria-hidden="true" />
                                    {{ t('pages.client.reservation.services.selected') }}
                                </p>
                            </button>
                        </div>

                        <KcEmptyState
                            v-else
                            :title="t('pages.client.reservation.services.empty_title')"
                            :description="t('pages.client.reservation.services.empty_description')"
                        >
                            <template #icon>
                                <Scissors class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>

                        <p v-if="form.errors.service_id" class="mt-3 text-sm text-kc-danger">
                            {{ firstError(form.errors, 'service_id') }}
                        </p>
                    </KcCard>

                    <KcCard
                        :title="t('pages.client.reservation.appointment.title')"
                        :subtitle="t('pages.client.reservation.appointment.subtitle')"
                    >
                        <form class="space-y-5" @submit.prevent="submit">
                            <!-- Variantes de la prestation choisie (spec §7). -->
                            <fieldset v-if="selectedVariantes.length">
                                <legend class="text-sm font-bold text-kc-text">
                                    {{ t('pages.client.reservation.services.variants_title') }}
                                </legend>
                                <p class="mt-1 text-xs text-kc-text-subtle">
                                    {{ t('pages.client.reservation.services.variants_hint') }}
                                </p>

                                <div class="mt-3 space-y-2" role="group" :aria-label="t('pages.client.reservation.services.variants_aria')">
                                    <button
                                        v-for="variante in selectedVariantes"
                                        :key="variante.id"
                                        type="button"
                                        :aria-pressed="String(form.service_variant_id) === String(variante.id)"
                                        class="flex w-full items-center gap-3 rounded-lg border p-3 text-left transition focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
                                        :class="String(form.service_variant_id) === String(variante.id)
                                            ? 'border-kc-accent bg-kc-accent-soft'
                                            : 'border-kc-border bg-kc-surface hover:border-kc-accent-border'"
                                        @click="setVariante(variante)"
                                    >
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm font-black text-kc-text">{{ variante.nom }}</span>
                                            <span v-if="variante.description" class="mt-0.5 block text-xs leading-5 text-kc-text-subtle">
                                                {{ variante.description }}
                                            </span>
                                        </span>

                                        <span class="shrink-0 text-right">
                                            <span class="block text-sm font-black text-kc-text">{{ formatCurrency(variante.prix) }}</span>
                                            <span class="block text-xs text-kc-text-subtle">{{ variante.duree }} {{ t('pages.client.reservation.services.duration_unit') }}</span>
                                        </span>

                                        <Check
                                            v-if="String(form.service_variant_id) === String(variante.id)"
                                            class="h-4 w-4 shrink-0 text-kc-accent"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </div>

                                <p v-if="form.errors.service_variant_id" class="mt-2 text-sm text-kc-danger">
                                    {{ firstError(form.errors, 'service_variant_id') }}
                                </p>
                            </fieldset>

                            <fieldset v-if="employesAutorises.length">
                                <legend class="text-sm font-bold text-kc-text">{{ t('pages.client.reservation.appointment.who_title') }}</legend>
                                <p class="mt-1 text-xs text-kc-text-subtle">
                                    {{ t('pages.client.reservation.appointment.who_hint') }}
                                </p>

                                <div class="mt-3 space-y-2" role="group" :aria-label="t('pages.client.reservation.appointment.who_aria')">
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
                                            :alt="t('pages.client.reservation.appointment.photo_alt', { name: employe.nom })"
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
                                :label="t('pages.client.reservation.appointment.date_label')"
                                :error="firstError(form.errors, 'date_rendez_vous')"
                                required
                            />

                            <template v-if="selectedService?.type === 'domicile'">
                                <KcTextarea
                                    id="adresse_rendez_vous"
                                    v-model="form.adresse_rendez_vous"
                                    name="adresse_rendez_vous"
                                    :rows="3"
                                    required
                                    maxlength="500"
                                    :label="t('pages.client.reservation.appointment.address_label')"
                                    :placeholder="t('pages.client.reservation.appointment.address_placeholder')"
                                    :error="firstError(form.errors, 'adresse_rendez_vous')"
                                />

                                <KcInput
                                    id="frais_deplacement"
                                    v-model.number="form.frais_deplacement"
                                    name="frais_deplacement"
                                    type="number"
                                    min="0"
                                    step="1"
                                    :label="t('pages.client.reservation.appointment.travel_label')"
                                    :hint="t('pages.client.reservation.appointment.travel_hint')"
                                    :error="firstError(form.errors, 'frais_deplacement')"
                                />
                            </template>

                            <!--
                                Promotions du professionnel (spec §26) : la
                                liste et les remises sont fournies par le
                                serveur, jamais calculees ici.
                            -->
                            <fieldset>
                                <legend class="text-sm font-bold text-kc-text">
                                    {{ t('pages.client.reservation.promotions.title') }}
                                </legend>
                                <p class="mt-1 text-xs text-kc-text-subtle">
                                    {{ t('pages.client.reservation.promotions.subtitle') }}
                                </p>

                                <div v-if="promotionsApplicables.length" class="mt-3 space-y-2">
                                    <div
                                        v-for="promotion in promotionsApplicables"
                                        :key="promotion.id"
                                        class="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3"
                                        :class="String(form.promotion_id) === String(promotion.id)
                                            ? 'border-kc-accent bg-kc-accent-soft'
                                            : 'border-kc-border bg-kc-surface'"
                                    >
                                        <div class="min-w-0">
                                            <p class="text-sm font-black text-kc-text">{{ promotion.titre }}</p>
                                            <p v-if="promotion.description" class="mt-0.5 text-xs leading-5 text-kc-text-subtle">
                                                {{ promotion.description }}
                                            </p>
                                            <p v-if="promotion.remise > 0" class="mt-1 text-xs font-bold uppercase tracking-[0.12em] text-kc-accent-strong">
                                                -{{ formatCurrency(promotion.remise) }}
                                            </p>
                                        </div>

                                        <KcButton
                                            v-if="String(form.promotion_id) === String(promotion.id)"
                                            variant="outline"
                                            size="sm"
                                            @click="retirerPromotion"
                                        >
                                            {{ t('pages.client.reservation.promotions.clear') }}
                                        </KcButton>
                                        <KcButton
                                            v-else
                                            variant="primary"
                                            size="sm"
                                            :disabled="promotionsEnCours"
                                            @click="appliquerPromotion(promotion)"
                                        >
                                            {{ t('pages.client.reservation.promotions.select') }}
                                        </KcButton>
                                    </div>
                                </div>

                                <KcEmptyState
                                    v-else-if="!promotionsEnCours"
                                    :title="t('pages.client.reservation.promotions.empty_title')"
                                    :description="t('pages.client.reservation.promotions.empty_description')"
                                >
                                    <template #icon>
                                        <Percent class="h-4 w-4" aria-hidden="true" />
                                    </template>
                                </KcEmptyState>

                                <p v-if="promotionsEnCours" class="mt-3 text-xs text-kc-text-subtle">
                                    {{ t('pages.client.reservation.promotions.loading') }}
                                </p>

                                <div class="mt-4 flex flex-wrap items-end gap-3">
                                    <div class="min-w-0 flex-1">
                                        <KcInput
                                            id="promotion_code"
                                            v-model="codePromotion"
                                            name="promotion_code"
                                            :label="t('pages.client.reservation.promotions.code_label')"
                                            :placeholder="t('pages.client.reservation.promotions.code_placeholder')"
                                            :hint="t('pages.client.reservation.promotions.code_hint')"
                                            maxlength="40"
                                        />
                                    </div>
                                    <KcButton
                                        variant="outline"
                                        :disabled="promotionsEnCours || codePromotion.trim() === ''"
                                        @click="appliquerCode"
                                    >
                                        {{ t('pages.client.reservation.promotions.code_apply') }}
                                    </KcButton>
                                </div>

                                <p v-if="erreurCode" class="mt-2 text-sm font-semibold text-kc-danger">
                                    {{ erreurCode }}
                                </p>

                                <p v-if="firstError(form.errors, 'promotion_id')" class="mt-2 text-sm text-kc-danger">
                                    {{ firstError(form.errors, 'promotion_id') }}
                                </p>
                            </fieldset>

                            <div class="rounded-lg bg-stone-950 p-6 text-white shadow-xl shadow-stone-900/10">
                                <p class="text-xs font-bold uppercase tracking-[0.19em] text-amber-300">{{ t('pages.client.reservation.appointment.total_label') }}</p>
                                <p class="mt-3 text-3xl font-black leading-none text-white">{{ formatCurrency(totalEstimate) }}</p>
                                <div class="mt-4 space-y-1.5 border-t border-white/15 pt-4 text-sm text-white/75">
                                    <p class="flex items-center justify-between gap-3">
                                        <span>{{ t('pages.client.reservation.appointment.summary_service') }}</span>
                                        <span class="font-bold text-white">{{ formatCurrency(prixPrestation) }}</span>
                                    </p>
                                    <p v-if="selectedVariante" class="flex items-center justify-between gap-3">
                                        <span>{{ t('pages.client.reservation.appointment.summary_variant') }}</span>
                                        <span class="font-bold text-white">{{ selectedVariante.nom }}</span>
                                    </p>
                                    <p class="flex items-center justify-between gap-3">
                                        <span>{{ t('pages.client.reservation.appointment.summary_travel') }}</span>
                                        <span class="font-bold text-white">{{ formatCurrency(Number(form.frais_deplacement || 0)) }}</span>
                                    </p>
                                    <p v-if="remiseEstimee > 0" class="flex items-center justify-between gap-3">
                                        <span>{{ t('pages.client.reservation.promotions.summary_remise') }}</span>
                                        <span class="font-bold text-amber-300">-{{ formatCurrency(remiseEstimee) }}</span>
                                    </p>
                                </div>
                                <p v-if="selectedService" class="mt-3 text-xs capitalize text-white/60">
                                    <template v-if="selectedEmploye">
                                        {{ t('pages.client.reservation.appointment.summary_line', {
                                            type: selectedService.type === 'domicile'
                                                ? t('pages.client.reservation.appointment.type_at_home')
                                                : t('pages.client.reservation.appointment.type_at_salon'),
                                            name: selectedEmploye.nom,
                                        }) }}
                                    </template>
                                    <template v-else>
                                        {{ t('pages.client.reservation.appointment.summary_line_alone', {
                                            type: selectedService.type === 'domicile'
                                                ? t('pages.client.reservation.appointment.type_at_home')
                                                : t('pages.client.reservation.appointment.type_at_salon'),
                                        }) }}
                                    </template>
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
                                {{ t('pages.client.reservation.actions.submit') }}
                            </KcButton>
                        </form>
                    </KcCard>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
