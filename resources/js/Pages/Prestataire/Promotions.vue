<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Percent, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { soumettreFormulaire } from '@/utils/formulaire.js';
import { t } from '@/utils/i18n';
import { pushToast } from '@/utils/toaster';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcInput from '@/Components/KcInput.vue';
import KcModal from '@/Components/KcModal.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcSelect from '@/Components/KcSelect.vue';
import KcStat from '@/Components/KcStat.vue';
import KcSwitch from '@/Components/KcSwitch.vue';
import KcTextarea from '@/Components/KcTextarea.vue';

const props = defineProps({
    /** Promotions du salon, releve par le serveur. */
    promotions: Array,
    /** Prestations du salon : cible possible d'une promotion. */
    services: Array,
    /** Types de promotion proposes (constantes du modele). */
    types: Array,
    /** Statistiques reelles : actives, total, utilisations, remise accordee. */
    stats: Object,
});

/**
 * Unites imposees par le type de promotion : le professionnel ne peut pas
 * changer l'unite de la remise dans ce cas (meme regle que le serveur).
 */
const UNITES_IMPOSEES = {
    reduction_pourcentage: 'pourcentage',
    reduction_fixe: 'montant',
};

/** Jours de la semaine, au format du planning (1 = lundi … 7 = dimanche). */
const JOURS = [
    { value: 1, cle: 'day_lundi' },
    { value: 2, cle: 'day_mardi' },
    { value: 3, cle: 'day_mercredi' },
    { value: 4, cle: 'day_jeudi' },
    { value: 5, cle: 'day_vendredi' },
    { value: 6, cle: 'day_samedi' },
    { value: 7, cle: 'day_dimanche' },
];

const modaleOuverte = ref(false);
const editionId = ref(null);
const suppression = ref(null);

const form = useForm({
    type: 'reduction_pourcentage',
    titre: '',
    description: '',
    valeur: '',
    unite_valeur: 'pourcentage',
    service_id: '',
    date_debut: '',
    date_fin: '',
    heure_debut: '',
    heure_fin: '',
    jours: [],
    max_utilisations: '',
    max_utilisations_par_client: '',
    code: '',
    actif: true,
});

const catalogue = computed(() => props.promotions ?? []);
const statistiques = computed(() => props.stats ?? {});

const typeOptions = computed(() => (props.types ?? []).map((type) => ({
    value: type,
    label: t(`libelles.promotion_type_${type}`),
})));

const serviceOptions = computed(() => [
    { value: '', label: t('pages.prestataire.promotions.label_service_none') },
    ...(props.services ?? []).map((service) => ({
        value: String(service.id),
        label: service.nom,
    })),
]);

const uniteOptions = computed(() => [
    { value: 'pourcentage', label: t('libelles.promotion_unite_pourcentage') },
    { value: 'montant', label: t('libelles.promotion_unite_montant') },
]);

/**
 * L'unite de la remise est imposee par certains types ; pour les autres le
 * professionnel choisit.
 */
const uniteImposee = computed(() => UNITES_IMPOSEES[form.type] ?? null);

/**
 * La prestation offerte ne porte pas de pourcentage : la remise vaut le
 * prix de la prestation visee, calcule par la plateforme.
 */
const valeurImposee = computed(() => form.type === 'prestation_offerte');

/**
 * Champs demandes par le type de promotion. Le serveur valide de son cote :
 * cette liste sert seulement a guider la saisie.
 */
const besoinPeriode = computed(() => form.type === 'promotion_periode');
const besoinHeures = computed(() => form.type === 'offre_heures_creuses');
const besoinService = computed(() => form.type === 'prestation_offerte');

/**
 * Le type de remise est-il un pourcentage ?
 */
const estPourcentage = computed(() => (uniteImposee.value ?? form.unite_valeur) === 'pourcentage');

function reinitialiser() {
    form.reset();
    form.clearErrors();
    form.type = 'reduction_pourcentage';
    form.unite_valeur = 'pourcentage';
    form.jours = [];
    form.actif = true;
    editionId.value = null;
}

function creer() {
    reinitialiser();
    modaleOuverte.value = true;
}

function modifier(promotion) {
    reinitialiser();
    editionId.value = promotion.id;
    form.type = promotion.type;
    form.titre = promotion.titre ?? '';
    form.description = promotion.description ?? '';
    form.valeur = promotion.valeur ?? '';
    form.unite_valeur = promotion.unite_valeur ?? 'pourcentage';
    form.service_id = promotion.service_id ? String(promotion.service_id) : '';
    form.date_debut = promotion.date_debut_iso ?? '';
    form.date_fin = promotion.date_fin_iso ?? '';
    form.heure_debut = promotion.heure_debut ?? '';
    form.heure_fin = promotion.heure_fin ?? '';
    form.jours = [...(promotion.jours ?? [])];
    form.max_utilisations = promotion.max_utilisations ?? '';
    form.max_utilisations_par_client = promotion.max_utilisations_par_client ?? '';
    form.code = promotion.code ?? '';
    form.actif = promotion.actif === true;
    modaleOuverte.value = true;
}

function fermer() {
    modaleOuverte.value = false;
    reinitialiser();
}

/**
 * Change le type de promotion : l'unite imposee est reportee, et la valeur
 * est reinitialisee pour ne pas conserver un pourcentage devenu un montant.
 */
function changerType(type) {
    form.type = type;

    if (UNITES_IMPOSEES[type]) {
        form.unite_valeur = UNITES_IMPOSEES[type];
    }

    form.valeur = '';
}

function basculerJour(jour) {
    form.jours = form.jours.includes(jour)
        ? form.jours.filter((item) => item !== jour)
        : [...form.jours, jour].sort((a, b) => a - b);
}

/**
 * Enregistre la promotion (creation ou modification).
 *
 * Le navigateur n'envoie que la definition de la promotion : la remise, les
 * montants et les plafonds sont recalcules par le serveur (spec §31).
 */
function enregistrer() {
    // La prestation offerte porte une remise nulle dans sa definition :
    // la remise reelle vaut le prix de la prestation visee, calcule par la
    // plateforme au moment de la reservation.
    form.valeur = valeurImposee.value ? 0 : Number(form.valeur);

    const url = editionId.value === null
        ? route('prestataire.promotions.store')
        : route('prestataire.promotions.update', editionId.value);

    const methode = editionId.value === null ? 'POST' : 'PATCH';

    soumettreFormulaire(form, url, {
        method: methode,
        preserveScroll: true,
        onSuccess: () => {
            fermer();
        },
        onError: () => {
            pushToast('error', t('pages.prestataire.promotions.error_save'));
        },
    });
}

/**
 * Supprime (ou desactive) une promotion. Le serveur decide : une promotion
 * deja utilisee est desactivee, jamais supprimee.
 */
function supprimer() {
    if (!suppression.value) {
        return;
    }

    router.delete(route('prestataire.promotions.destroy', suppression.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            suppression.value = null;
        },
        onError: () => {
            pushToast('error', t('pages.prestataire.promotions.error_save'));
        },
    });
}
</script>

<template>
    <Head :title="t('pages.prestataire.promotions.head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.prestataire.promotions.eyebrow')"
                :title="t('pages.prestataire.promotions.title')"
                :subtitle="t('pages.prestataire.promotions.subtitle')"
            >
                <template #actions>
                    <KcButton variant="primary" size="lg" @click="creer">
                        <Plus class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.prestataire.promotions.action_create') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <KcStat
                        :label="t('pages.prestataire.promotions.stats_actives')"
                        :value="statistiques.actives ?? 0"
                        tone="brand"
                    />
                    <KcStat
                        :label="t('pages.prestataire.promotions.stats_total')"
                        :value="statistiques.total ?? 0"
                    />
                    <KcStat
                        :label="t('pages.prestataire.promotions.stats_usages')"
                        :value="statistiques.utilisations ?? 0"
                    />
                    <KcStat
                        :label="t('pages.prestataire.promotions.stats_remise')"
                        :value="statistiques.remise_accordee ?? 0"
                        tone="warning"
                    />
                </div>

                <KcCard
                    :title="t('pages.prestataire.promotions.list_title')"
                    :subtitle="t('pages.prestataire.promotions.list_subtitle')"
                >
                    <ul v-if="catalogue.length" class="space-y-4">
                        <li
                            v-for="promotion in catalogue"
                            :key="promotion.id"
                            class="rounded-lg border border-kc-border bg-kc-surface-2 p-4 sm:p-5"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-sm font-black text-kc-text">{{ promotion.titre }}</h3>
                                        <KcBadge :variant="promotion.actif ? 'emerald' : 'stone'" dot>
                                            {{ promotion.actif
                                                ? t('pages.prestataire.promotions.badge_active')
                                                : t('pages.prestataire.promotions.badge_inactive') }}
                                        </KcBadge>
                                    </div>

                                    <p class="mt-1 text-xs font-bold uppercase tracking-label text-kc-accent-strong">
                                        {{ t(`libelles.promotion_type_${promotion.type}`) }} · {{ promotion.remise }}
                                    </p>

                                    <p v-if="promotion.description" class="mt-2 text-sm leading-6 text-kc-text-muted">
                                        {{ promotion.description }}
                                    </p>

                                    <p v-if="promotion.conditions" class="mt-2 text-sm leading-6 text-kc-text-muted">
                                        {{ promotion.conditions }}
                                    </p>

                                    <p class="mt-2 text-xs text-kc-text-subtle">
                                        {{ t('pages.prestataire.promotions.usage_label', { count: promotion.utilisations }) }}
                                        ·
                                        {{ t('pages.prestataire.promotions.clients_label', { count: promotion.clients }) }}
                                        ·
                                        {{ t('pages.prestataire.promotions.remise_accordee', { montant: promotion.remise_accordee }) }}
                                    </p>

                                    <p v-if="promotion.code" class="mt-2 text-xs font-bold text-kc-text-muted">
                                        {{ t('pages.prestataire.promotions.label_code') }} : {{ promotion.code }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <KcButton variant="outline" size="sm" @click="modifier(promotion)">
                                        <Pencil class="h-4 w-4" aria-hidden="true" />
                                        {{ t('pages.prestataire.promotions.action_edit') }}
                                    </KcButton>
                                    <KcButton variant="danger" size="sm" @click="suppression = promotion">
                                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                                        {{ t('pages.prestataire.promotions.action_delete') }}
                                    </KcButton>
                                </div>
                            </div>
                        </li>
                    </ul>

                    <KcEmptyState
                        v-else
                        :title="t('pages.prestataire.promotions.empty_title')"
                        :description="t('pages.prestataire.promotions.empty_description')"
                    >
                        <template #icon>
                            <Percent class="h-4 w-4" aria-hidden="true" />
                        </template>
                        <template #action>
                            <KcButton variant="primary" @click="creer">
                                {{ t('pages.prestataire.promotions.action_create') }}
                            </KcButton>
                        </template>
                    </KcEmptyState>
                </KcCard>

                <div class="flex items-start gap-3 rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-kc-accent-soft text-kc-accent">
                        <Percent class="h-4 w-4" aria-hidden="true" />
                    </span>
                    <p class="text-sm leading-6 text-kc-text-muted">
                        {{ t('pages.prestataire.promotions.help_text') }}
                    </p>
                </div>
            </div>
        </div>

        <!--
            Formulaire de creation / modification. La remise est recalculee
            par le serveur : le navigateur ne fixe aucun montant.
        -->
        <KcModal
            :open="modaleOuverte"
            size="lg"
            :title="editionId === null
                ? t('pages.prestataire.promotions.modal_create_title')
                : t('pages.prestataire.promotions.modal_edit_title')"
            :description="t('pages.prestataire.promotions.modal_description')"
            @close="fermer"
        >
            <div class="space-y-4">
                <KcSelect
                    :model-value="form.type"
                    :options="typeOptions"
                    :label="t('pages.prestataire.promotions.label_type')"
                    :error="form.errors.type"
                    required
                    @update:model-value="changerType"
                />

                <KcInput
                    v-model="form.titre"
                    name="titre"
                    :label="t('pages.prestataire.promotions.label_title')"
                    :placeholder="t('pages.prestataire.promotions.placeholder_title')"
                    :hint="t('pages.prestataire.promotions.hint_title')"
                    :error="form.errors.titre"
                    maxlength="120"
                    required
                />

                <KcTextarea
                    v-model="form.description"
                    name="description"
                    rows="3"
                    :label="t('pages.prestataire.promotions.label_description')"
                    :placeholder="t('pages.prestataire.promotions.placeholder_description')"
                    :hint="t('pages.prestataire.promotions.hint_description')"
                    :error="form.errors.description"
                    maxlength="1000"
                />

                <div class="grid gap-4 sm:grid-cols-2">
                    <KcInput
                        v-model="form.valeur"
                        name="valeur"
                        type="number"
                        step="0.01"
                        min="0"
                        :max="estPourcentage ? 100 : null"
                        :label="t('pages.prestataire.promotions.label_value')"
                        :hint="t('pages.prestataire.promotions.hint_value')"
                        :error="form.errors.valeur"
                        required
                    />

                    <KcSelect
                        v-model="form.unite_valeur"
                        name="unite_valeur"
                        :options="uniteOptions"
                        :label="t('pages.prestataire.promotions.label_unit')"
                        :error="form.errors.unite_valeur"
                        :disabled="uniteImposee !== null"
                    />
                </div>

                <KcSelect
                    v-model="form.service_id"
                    name="service_id"
                    :options="serviceOptions"
                    :label="t('pages.prestataire.promotions.label_service')"
                    :hint="t('pages.prestataire.promotions.hint_service')"
                    :error="form.errors.service_id"
                    :required="besoinService"
                />

                <div class="grid gap-4 sm:grid-cols-2">
                    <KcInput
                        v-model="form.date_debut"
                        name="date_debut"
                        type="date"
                        :label="t('pages.prestataire.promotions.label_period')"
                        :hint="t('pages.prestataire.promotions.hint_period')"
                        :error="form.errors.date_debut"
                        :required="besoinPeriode"
                    />
                    <KcInput
                        v-model="form.date_fin"
                        name="date_fin"
                        type="date"
                        :label="t('pages.prestataire.promotions.label_period')"
                        :hint="t('pages.prestataire.promotions.hint_period')"
                        :error="form.errors.date_fin"
                        :required="besoinPeriode"
                    />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <KcInput
                        v-model="form.heure_debut"
                        name="heure_debut"
                        type="time"
                        :label="t('pages.prestataire.promotions.label_hours')"
                        :hint="t('pages.prestataire.promotions.hint_hours')"
                        :error="form.errors.heure_debut"
                        :required="besoinHeures"
                    />
                    <KcInput
                        v-model="form.heure_fin"
                        name="heure_fin"
                        type="time"
                        :label="t('pages.prestataire.promotions.label_hours')"
                        :hint="t('pages.prestataire.promotions.hint_hours')"
                        :error="form.errors.heure_fin"
                        :required="besoinHeures"
                    />
                </div>

                <fieldset>
                    <legend class="text-sm font-bold text-kc-text">
                        {{ t('pages.prestataire.promotions.label_days') }}
                    </legend>
                    <p class="mt-1 text-xs text-kc-text-subtle">
                        {{ t('pages.prestataire.promotions.hint_days') }}
                    </p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button
                            v-for="jour in JOURS"
                            :key="jour.value"
                            type="button"
                            class="rounded-full border px-3 py-1.5 text-xs font-bold transition"
                            :class="form.jours.includes(jour.value)
                                ? 'border-kc-accent bg-kc-accent-soft text-kc-accent-strong'
                                : 'border-kc-border bg-kc-surface text-kc-text-muted'"
                            :aria-pressed="form.jours.includes(jour.value)"
                            @click="basculerJour(jour.value)"
                        >
                            {{ t(`pages.prestataire.promotions.${jour.cle}`) }}
                        </button>
                    </div>
                    <p v-if="form.errors.jours" class="mt-2 text-xs font-semibold text-kc-danger">
                        {{ form.errors.jours }}
                    </p>
                </fieldset>

                <div class="grid gap-4 sm:grid-cols-2">
                    <KcInput
                        v-model="form.max_utilisations"
                        name="max_utilisations"
                        type="number"
                        min="1"
                        :label="t('pages.prestataire.promotions.label_max_uses')"
                        :hint="t('pages.prestataire.promotions.hint_max_uses')"
                        :error="form.errors.max_utilisations"
                    />
                    <KcInput
                        v-model="form.max_utilisations_par_client"
                        name="max_utilisations_par_client"
                        type="number"
                        min="1"
                        :label="t('pages.prestataire.promotions.label_max_uses_client')"
                        :hint="t('pages.prestataire.promotions.hint_max_uses_client')"
                        :error="form.errors.max_utilisations_par_client"
                    />
                </div>

                <KcInput
                    v-model="form.code"
                    name="code"
                    :label="t('pages.prestataire.promotions.label_code')"
                    :placeholder="t('pages.prestataire.promotions.placeholder_code')"
                    :hint="t('pages.prestataire.promotions.hint_code')"
                    :error="form.errors.code"
                    maxlength="40"
                />

                <KcSwitch
                    v-model="form.actif"
                    :label="t('pages.prestataire.promotions.label_active')"
                    :description="t('pages.prestataire.promotions.hint_active')"
                />
            </div>

            <template #footer>
                <KcButton variant="outline" @click="fermer">
                    {{ t('pages.prestataire.promotions.action_cancel') }}
                </KcButton>
                <KcButton variant="primary" :loading="form.processing" @click="enregistrer">
                    {{ t('pages.prestataire.promotions.action_save') }}
                </KcButton>
            </template>
        </KcModal>

        <!--
            Confirmation de suppression. Le serveur desactive la promotion si
            elle a deja ete utilisee, afin de preserver l'historique.
        -->
        <KcModal
            :open="suppression !== null"
            size="sm"
            :title="t('pages.prestataire.promotions.delete_confirm_title')"
            :description="suppression
                ? t('pages.prestataire.promotions.delete_confirm_text', { titre: suppression.titre })
                : null"
            @close="suppression = null"
        >
            <template #footer>
                <KcButton variant="outline" @click="suppression = null">
                    {{ t('pages.prestataire.promotions.action_cancel') }}
                </KcButton>
                <KcButton variant="danger" @click="supprimer">
                    <Trash2 class="h-4 w-4" aria-hidden="true" />
                    {{ t('pages.prestataire.promotions.action_confirm_delete') }}
                </KcButton>
            </template>
        </KcModal>
    </AuthenticatedLayout>
</template>
