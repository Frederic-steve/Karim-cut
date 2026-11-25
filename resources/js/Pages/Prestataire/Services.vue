<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ImagePlus, Layers, Pencil, Plus, Scissors, Trash2, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';
import { soumettreFormulaire } from '@/utils/formulaire.js';
import { t } from '@/utils/i18n';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcFileInput from '@/Components/KcFileInput.vue';
import KcInput from '@/Components/KcInput.vue';
import KcModal from '@/Components/KcModal.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcSelect from '@/Components/KcSelect.vue';
import KcSwitch from '@/Components/KcSwitch.vue';
import KcTable from '@/Components/KcTable.vue';
import KcTextarea from '@/Components/KcTextarea.vue';
import { pushToast } from '@/utils/toaster';

const props = defineProps({
    /** Paginateur serialise par Inertia : elements dans `data`, liens dans `links`. */
    services: Object,
    accepteDomicile: Boolean,
    /** Categories actives proposees dans le formulaire (spec §6). */
    categories: Array,
});

const editingId = ref(null);
const pendingDeletion = ref(null);
const deletingId = ref(null);
const form = useForm({
    nom_service: '',
    description: '',
    image: null,
    supprimer_image: false,
    prix: '',
    duree_minutes: 30,
    type_service: 'salon',
    category_id: '',
    statut: 'actif',
});

const catalogue = computed(() => props.services?.data ?? []);

/**
 * Categories proposables : la liste vient de la taxonomie globale de la
 * plateforme, aucune categorie n'est inventee cote navigateur.
 */
const categoryOptions = computed(() => [
    { value: '', label: t('pages.prestataire.services.form.categorie_none') },
    ...(props.categories ?? []).map((categorie) => ({
        value: String(categorie.id),
        label: categorie.nom,
    })),
]);

/**
 * Le statut est porte par un interrupteur : la valeur envoyee au serveur
 * reste le libelle de la nomenclature (`actif` / `inactif`).
 */
const statutActif = computed({
    get: () => form.statut !== 'inactif',
    set: (value) => {
        form.statut = value ? 'actif' : 'inactif';
    },
});

// Nombre total de prestations du catalogue : le paginateur fait foi, la
// longueur de la page courante sert de repli.
const totalCatalogue = computed(() => props.services?.total ?? catalogue.value.length);

// Illustration saisie en cours (apercu local) et illustration deja
// enregistree pour la prestation en cours de modification.
const apercuImage = ref(null);
const imageExistante = ref(null);

function revokeApercu() {
    if (apercuImage.value) {
        URL.revokeObjectURL(apercuImage.value);
        apercuImage.value = null;
    }
}

onBeforeUnmount(revokeApercu);

function resetForm() {
    form.reset();
    form.clearErrors();
    editingId.value = null;
    imageExistante.value = null;
    revokeApercu();
}

function edit(service) {
    editingId.value = service.id;
    form.nom_service = service.nom;
    form.description = service.description ?? '';
    form.prix = service.prix;
    form.duree_minutes = service.duree;
    form.type_service = service.type;
    form.category_id = service.categorie_id ?? '';
    form.statut = service.statut ?? 'actif';
    form.image = null;
    form.supprimer_image = false;
    imageExistante.value = service.image ?? null;
    revokeApercu();
}

function choisirImage(event) {
    const file = event.target.files?.[0] ?? null;
    form.image = file;
    form.supprimer_image = false;
    revokeApercu();

    if (file) {
        apercuImage.value = URL.createObjectURL(file);
    }
}

function retirerImage() {
    form.image = null;
    form.supprimer_image = true;
    revokeApercu();
}

function annulerRetraitImage() {
    form.supprimer_image = false;
}

/**
 * L'illustration est un fichier : l'envoi passe par le helper, qui transporte
 * la requete en POST avec le champ `_method` (contrainte PHP : un corps
 * multipart n'est analyse que pour un POST).
 */
function save() {
    const options = {
        preserveScroll: true,
        onSuccess: resetForm,
        onError: () => {
            // Les erreurs de validation restent affichees sous chaque champ.
        },
    };

    if (editingId.value) {
        soumettreFormulaire(form, route('prestataire.services.update', editingId.value), {
            ...options,
            method: 'PATCH',
        });

        return;
    }

    soumettreFormulaire(form, route('prestataire.services.store'), { ...options, method: 'POST' });
}

/**
 * Suppression : deux temps. La premiere demande une confirmation explicite,
 * la seconde execute l'action irreversible.
 */
function requestDeletion(service) {
    pendingDeletion.value = service;
}

function cancelDeletion() {
    pendingDeletion.value = null;
}

function confirmDeletion() {
    if (!pendingDeletion.value) {
        return;
    }

    deletingId.value = pendingDeletion.value.id;

    router.delete(route('prestataire.services.destroy', pendingDeletion.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            pendingDeletion.value = null;
        },
        onError: () => {
                pushToast('error', t('pages.prestataire.services.error_delete'));
            },
        onFinish: () => {
            deletingId.value = null;
        },
    });
}

/**
 * Lieu de realisation : le serveur renvoie la valeur brute, le libelle
 * traduit vient du dictionnaire partage.
 */
function typeLabel(type) {
    return type === 'domicile' ? t('libelles.a_domicile') : t('libelles.au_salon');
}

/**
 * Nombre de variantes d'une prestation : le compteur vient des donnees
 * reelles du serveur, jamais d'une estimation.
 */
function varianteLabel(variantes) {
    const nombre = (variantes ?? []).length;

    return nombre === 1
        ? t('pages.prestataire.services.variantes.count_one')
        : t('pages.prestataire.services.variantes.count_many', { count: nombre });
}

/* ------------------------------------------------------------------ *
 * Variantes de prestation (spec §7).
 *
 * Chaque variante appartient a une prestation du professionnel : elle a
 * son propre prix et sa propre duree. Le serveur les recalcule au moment
 * de la reservation, le navigateur ne fait que les declarer.
 * ------------------------------------------------------------------ */

/** Prestation dont les variantes sont ouvertes (null = fenetre fermee). */
const varianteServiceId = ref(null);

/** Variante en cours de modification (null = creation). */
const varianteEditingId = ref(null);

/** Variante dont la suppression est en attente de confirmation. */
const varianteSuppression = ref(null);
const varianteDeletingId = ref(null);

const varianteForm = useForm({
    nom: '',
    description: '',
    prix: '',
    duree_minutes: 30,
    actif: true,
});

/**
 * Prestation dont les variantes sont ouvertes : elle provient du catalogue
 * affiche, les variantes sont donc celles connues du serveur.
 */
const serviceVariantes = computed(() => catalogue.value.find((service) => String(service.id) === String(varianteServiceId.value)) ?? null);

function openVariantes(service) {
    varianteServiceId.value = service.id;
    varianteEditingId.value = null;
    varianteSuppression.value = null;
    varianteForm.reset();
    varianteForm.clearErrors();
}

function closeVariantes() {
    varianteServiceId.value = null;
    varianteEditingId.value = null;
    varianteSuppression.value = null;
    varianteForm.reset();
    varianteForm.clearErrors();
}

function editVariante(variante) {
    varianteEditingId.value = variante.id;
    varianteSuppression.value = null;
    varianteForm.nom = variante.nom;
    varianteForm.description = variante.description ?? '';
    varianteForm.prix = variante.prix;
    varianteForm.duree_minutes = variante.duree;
    varianteForm.actif = variante.actif;
    varianteForm.clearErrors();
}

function resetVariante() {
    varianteEditingId.value = null;
    varianteForm.reset();
    varianteForm.clearErrors();
}

function saveVariante() {
    const options = {
        preserveScroll: true,
        // L'etat de la page est conserve : la fenetre des variantes reste
        // ouverte et la liste rafraichit avec les donnees du serveur.
        preserveState: true,
        onSuccess: () => {
            varianteEditingId.value = null;
            varianteForm.reset();
            varianteForm.clearErrors();
        },
    };

    if (varianteEditingId.value) {
        varianteForm.patch(route('prestataire.variantes.update', varianteEditingId.value), options);

        return;
    }

    varianteForm.post(route('prestataire.services.variantes.store', varianteServiceId.value), options);
}

function requestVarianteDeletion(variante) {
    varianteSuppression.value = variante;
}

function cancelVarianteDeletion() {
    varianteSuppression.value = null;
}

function confirmVarianteDeletion() {
    if (!varianteSuppression.value) {
        return;
    }

    varianteDeletingId.value = varianteSuppression.value.id;

    router.delete(route('prestataire.variantes.destroy', varianteSuppression.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            varianteSuppression.value = null;
        },
        onError: () => {
            pushToast('error', t('pages.prestataire.services.variantes.error_delete'));
        },
        onFinish: () => {
            varianteDeletingId.value = null;
        },
    });
}

/**
 * Remonte le formulaire de creation pour ne pas laisser l'utilisateur bloque.
 */
function focusForm() {
    const cible = document.getElementById('formulaire-prestation');

    if (cible) {
        cible.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}
</script>

<template>
    <Head :title="t('pages.prestataire.services.head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.prestataire.services.eyebrow')"
                :title="t('pages.prestataire.services.title')"
                :subtitle="t('pages.prestataire.services.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('prestataire.dashboard')" variant="outline" size="lg">
                        {{ t('pages.prestataire.common.back_dashboard') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <KcCard
                    :title="editingId ? t('pages.prestataire.services.form.edit_title') : t('pages.prestataire.services.form.create_title')"
                    :subtitle="t('pages.prestataire.services.form.subtitle')"
                    featured
                >
                    <template #header>
                        <div class="flex w-full flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-black leading-tight text-kc-text">
                                    {{ editingId ? t('pages.prestataire.services.form.edit_title') : t('pages.prestataire.services.form.create_title') }}
                                </h2>
                                <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ t('pages.prestataire.services.form.subtitle') }}</p>
                            </div>
                            <button
                                v-if="editingId"
                                type="button"
                                :title="t('pages.prestataire.common.cancel_edit')"
                                :aria-label="t('pages.prestataire.common.cancel_edit')"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-kc-border-strong bg-kc-surface text-kc-text-muted shadow-sm transition hover:bg-kc-surface-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20"
                                @click="resetForm"
                            >
                                <X class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>
                    </template>

                    <form id="formulaire-prestation" class="grid gap-5 md:grid-cols-2 xl:grid-cols-3" enctype="multipart/form-data" @submit.prevent="save">
                        <KcInput
                            id="nom_service"
                            v-model="form.nom_service"
                            name="nom_service"
                            type="text"
                            maxlength="120"
                            required
                            :label="t('pages.prestataire.services.form.label_nom')"
                            :placeholder="t('pages.prestataire.services.form.placeholder_nom')"
                            :error="form.errors.nom_service"
                        />

                        <KcInput
                            id="prix"
                            v-model.number="form.prix"
                            name="prix"
                            type="number"
                            min="1"
                            step="1"
                            required
                            placeholder="15000"
                            :label="t('pages.prestataire.services.form.label_prix')"
                            :error="form.errors.prix"
                        />

                        <KcInput
                            id="duree_minutes"
                            v-model.number="form.duree_minutes"
                            name="duree_minutes"
                            type="number"
                            min="5"
                            max="1440"
                            step="5"
                            required
                            placeholder="30"
                            :label="t('pages.prestataire.services.form.label_duree')"
                            :error="form.errors.duree_minutes"
                        />

                        <KcSelect
                            v-model="form.type_service"
                            name="type_service"
                            :label="t('pages.prestataire.services.form.label_lieu')"
                            :error="form.errors.type_service"
                            required
                        >
                            <option value="salon">{{ t('libelles.au_salon') }}</option>
                            <option value="domicile" :disabled="!props.accepteDomicile">{{ t('libelles.a_domicile') }}</option>
                        </KcSelect>

                        <KcSelect
                            v-model="form.category_id"
                            name="category_id"
                            :label="t('pages.prestataire.services.form.label_categorie')"
                            :options="categoryOptions"
                            :error="form.errors.category_id"
                        />

                        <div class="md:col-span-2 xl:col-span-3">
                            <KcSwitch
                                id="statut_prestation"
                                v-model="statutActif"
                                :label="t('pages.prestataire.services.status.toggle_label')"
                                :description="statutActif
                                    ? t('pages.prestataire.services.status.actif_hint')
                                    : t('pages.prestataire.services.status.inactif_hint')"
                            />
                            <p v-if="form.errors.statut" class="mt-2 text-sm text-kc-danger">
                                {{ form.errors.statut }}
                            </p>
                        </div>

                        <KcTextarea
                            id="description"
                            v-model="form.description"
                            name="description"
                            class="md:col-span-2"
                            :rows="2"
                            maxlength="2000"
                            :label="t('pages.prestataire.services.form.label_description')"
                            :placeholder="t('pages.prestataire.services.form.placeholder_description')"
                            :error="form.errors.description"
                        />

                        <div class="md:col-span-2 xl:col-span-3">
                            <div class="grid gap-5 sm:grid-cols-[12rem_1fr] sm:items-center">
                                <div class="aspect-[4/3] overflow-hidden rounded-lg bg-kc-surface-3">
                                    <img v-if="apercuImage" :src="apercuImage" :alt="t('pages.prestataire.services.form.alt_preview')" class="h-full w-full object-cover" />
                                    <img v-else-if="imageExistante && !form.supprimer_image" :src="imageExistante" :alt="t('pages.prestataire.services.form.alt_current')" class="h-full w-full object-cover" />
                                    <div v-else class="flex h-full items-center justify-center text-kc-text-faint">
                                        <ImagePlus class="h-5 w-5" aria-hidden="true" />
                                    </div>
                                </div>
                                <div>
                                    <KcFileInput
                                        id="image"
                                        :label="t('pages.prestataire.services.form.label_image')"
                                        accept="image/jpeg,image/png,image/webp"
                                        :error="form.errors.image"
                                        @change="choisirImage"
                                    />

                                    <p class="mt-2 text-xs text-kc-text-subtle">
                                        {{ t('pages.prestataire.services.form.image_help') }}
                                    </p>

                                    <button
                                        v-if="imageExistante && !form.supprimer_image"
                                        type="button"
                                        class="mt-3 text-xs font-bold text-kc-accent underline underline-offset-4 transition hover:text-kc-accent-strong"
                                        @click="retirerImage"
                                    >
                                        {{ t('pages.prestataire.services.form.remove_image') }}
                                    </button>
                                    <button
                                        v-else-if="form.supprimer_image"
                                        type="button"
                                        class="mt-3 text-xs font-bold text-kc-text-muted underline underline-offset-4 transition hover:text-kc-text"
                                        @click="annulerRetraitImage"
                                    >
                                        {{ t('pages.prestataire.services.form.cancel_remove') }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-end">
                            <KcButton type="submit" variant="primary" :loading="form.processing" :disabled="form.processing">
                                <Plus v-if="!editingId && !form.processing" class="h-4 w-4" aria-hidden="true" />
                                {{ form.processing
                                    ? t('pages.prestataire.common.saving')
                                    : (editingId
                                        ? t('pages.prestataire.common.save_changes')
                                        : t('pages.prestataire.services.form.submit_create')) }}
                            </KcButton>
                        </div>
                    </form>

                    <p v-if="!props.accepteDomicile" class="mt-4 text-xs text-kc-text-subtle">
                        {{ t('pages.prestataire.services.domicile_disabled') }}
                    </p>
                </KcCard>

                <section>
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <h2 class="text-lg font-black leading-tight text-kc-text">{{ t('pages.prestataire.services.list_title') }}</h2>
                        <KcBadge variant="neutral">{{ totalCatalogue }}</KcBadge>
                    </div>

                    <template v-if="catalogue.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="mt-4 hidden md:block">
                            <KcTable :caption="t('pages.prestataire.services.table_caption')">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.services.columns.service') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.services.columns.categorie') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.services.columns.duree') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.services.columns.lieu') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.services.columns.price') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.services.columns.variantes') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.services.columns.statut') }}</th>
                                        <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.services.columns.actions') }}</th>
                                    </tr>
                                </template>

                                <tr v-for="service in catalogue" :key="service.id" class="align-top">
                                    <td class="px-4 py-4">
                                        <div class="flex items-start gap-3">
                                            <div class="h-14 w-20 shrink-0 overflow-hidden rounded-lg bg-kc-surface-3">
                                                <img
                                                    v-if="service.image"
                                                    :src="service.image"
                                                    :alt="t('pages.prestataire.services.alt_illustration', { nom: service.nom })"
                                                    class="h-full w-full object-cover"
                                                    loading="lazy"
                                                />
                                                <div v-else class="flex h-full items-center justify-center text-kc-text-faint">
                                                    <ImagePlus class="h-4 w-4" aria-hidden="true" />
                                                </div>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-sm font-black text-kc-text">{{ service.nom }}</p>
                                                <p v-if="service.description" class="mt-1 max-w-sm text-sm leading-6 text-kc-text-muted">
                                                    {{ service.description }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-body">
                                        <span v-if="service.categorie">{{ service.categorie }}</span>
                                        <span v-else class="text-kc-text-subtle">{{ t('pages.prestataire.services.no_category') }}</span>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-body">{{ t('pages.prestataire.services.duration', { duree: service.duree }) }}</td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="service.type === 'domicile' ? 'amber' : 'rose'">
                                            {{ typeLabel(service.type) }}
                                        </KcBadge>
                                    </td>
                                    <td class="px-4 py-4 text-sm font-black text-kc-text">{{ service.prix_formate }}</td>
                                    <td class="px-4 py-4">
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-kc-border-strong bg-kc-surface px-2.5 py-1.5 text-xs font-bold text-kc-text-muted shadow-sm transition hover:border-kc-accent-border hover:text-kc-accent focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20"
                                            @click="openVariantes(service)"
                                        >
                                            <Layers class="h-3.5 w-3.5" aria-hidden="true" />
                                            {{ varianteLabel(service.variantes) }}
                                        </button>
                                    </td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="service.statut === 'inactif' ? 'stone' : 'emerald'" dot>
                                            {{ service.statut === 'inactif'
                                                ? t('pages.prestataire.services.status.inactif')
                                                : t('pages.prestataire.services.status.actif') }}
                                        </KcBadge>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <button
                                                type="button"
                                                :title="t('pages.prestataire.services.modify_service', { nom: service.nom })"
                                                :aria-label="t('pages.prestataire.services.modify_service', { nom: service.nom })"
                                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-kc-border-strong bg-kc-surface text-kc-text-muted shadow-sm transition hover:border-kc-accent-border hover:text-kc-accent focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20"
                                                @click="edit(service)"
                                            >
                                                <Pencil class="h-4 w-4" aria-hidden="true" />
                                            </button>
                                            <button
                                                type="button"
                                                :title="t('pages.prestataire.services.delete_service', { nom: service.nom })"
                                                :aria-label="t('pages.prestataire.services.delete_service', { nom: service.nom })"
                                                :disabled="deletingId !== null"
                                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-kc-border-strong bg-kc-surface text-kc-text-muted shadow-sm transition hover:border-kc-accent-border hover:text-kc-accent focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20 disabled:opacity-60"
                                                @click="requestDeletion(service)"
                                            >
                                                <Trash2 class="h-4 w-4" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="mt-4 space-y-4 md:hidden">
                            <article
                                v-for="service in catalogue"
                                :key="service.id"
                                class="overflow-hidden rounded-lg border border-kc-border bg-kc-surface shadow-sm"
                            >
                                <div class="aspect-[16/10] w-full overflow-hidden bg-kc-surface-3">
                                    <img
                                        v-if="service.image"
                                        :src="service.image"
                                        :alt="t('pages.prestataire.services.alt_illustration', { nom: service.nom })"
                                        class="h-full w-full object-cover"
                                        loading="lazy"
                                    />
                                    <div v-else class="flex h-full items-center justify-center text-kc-text-faint">
                                        <ImagePlus class="h-6 w-6" aria-hidden="true" />
                                    </div>
                                </div>

                                <div class="p-5">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <h3 class="text-base font-black text-kc-text">{{ service.nom }}</h3>
                                        <span class="text-sm font-black text-kc-text">{{ service.prix_formate }}</span>
                                    </div>

                                    <p v-if="service.description" class="mt-2 text-sm leading-6 text-kc-text-muted">
                                        {{ service.description }}
                                    </p>

                                    <div class="mt-3 flex flex-wrap items-center gap-3">
                                        <span class="text-xs text-kc-text-subtle">{{ t('pages.prestataire.services.duration', { duree: service.duree }) }}</span>
                                        <KcBadge :variant="service.type === 'domicile' ? 'amber' : 'rose'">
                                            {{ typeLabel(service.type) }}
                                        </KcBadge>
                                        <KcBadge :variant="service.statut === 'inactif' ? 'stone' : 'emerald'" dot>
                                            {{ service.statut === 'inactif'
                                                ? t('pages.prestataire.services.status.inactif')
                                                : t('pages.prestataire.services.status.actif') }}
                                        </KcBadge>
                                    </div>

                                    <p v-if="service.categorie" class="mt-2 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        {{ service.categorie }}
                                    </p>

                                    <div class="mt-4 flex flex-wrap items-center gap-2">
                                        <KcButton variant="outline" size="sm" @click="openVariantes(service)">
                                            <Layers class="h-4 w-4" aria-hidden="true" />
                                            {{ varianteLabel(service.variantes) }}
                                        </KcButton>
                                        <KcButton variant="outline" size="sm" @click="edit(service)">
                                            <Pencil class="h-4 w-4" aria-hidden="true" />
                                            {{ t('pages.prestataire.common.modify') }}
                                        </KcButton>
                                        <KcButton
                                            variant="danger"
                                            size="sm"
                                            :disabled="deletingId !== null"
                                            @click="requestDeletion(service)"
                                        >
                                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                                            {{ t('pages.prestataire.common.delete') }}
                                        </KcButton>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        class="mt-4"
                        :title="t('pages.prestataire.services.empty_title')"
                        :description="t('pages.prestataire.services.empty_description')"
                    >
                        <template #icon>
                            <Scissors class="h-4 w-4" aria-hidden="true" />
                        </template>
                        <template #action>
                            <KcButton variant="primary" size="lg" @click="focusForm">
                                <Plus class="h-4 w-4" aria-hidden="true" />
                                {{ t('pages.prestataire.services.add') }}
                            </KcButton>
                        </template>
                    </KcEmptyState>

                    <KcPagination
                        v-if="props.services?.data?.length"
                        class="mt-8"
                        :paginator="props.services"
                    />

                    <!-- Confirmation de suppression : l'action est definitive, elle passe par une modale. -->
                    <KcModal
                        :open="pendingDeletion !== null"
                        :title="t('pages.prestataire.common.delete_title')"
                        :description="pendingDeletion
                            ? t('pages.prestataire.services.delete.message', { nom: pendingDeletion.nom })
                            : null"
                        size="md"
                        @close="cancelDeletion"
                    >
                        <template #footer>
                            <KcButton variant="outline" :disabled="deletingId !== null" @click="cancelDeletion">
                                {{ t('pages.prestataire.common.cancel') }}
                            </KcButton>
                            <KcButton
                                variant="danger"
                                :loading="deletingId === pendingDeletion?.id"
                                :disabled="deletingId !== null"
                                @click="confirmDeletion"
                            >
                                {{ t('pages.prestataire.common.delete_confirm') }}
                            </KcButton>
                        </template>
                    </KcModal>

                    <!-- Variantes de la prestation (spec §7). -->
                    <KcModal
                        :open="varianteServiceId !== null"
                        :title="serviceVariantes
                            ? t('pages.prestataire.services.variantes.title', { nom: serviceVariantes.nom })
                            : null"
                        :description="t('pages.prestataire.services.variantes.subtitle')"
                        size="xl"
                        @close="closeVariantes"
                    >
                        <div class="space-y-6">
                            <!-- Variantes existantes -->
                            <ul v-if="serviceVariantes?.variantes?.length" class="space-y-3">
                                <li
                                    v-for="variante in serviceVariantes.variantes"
                                    :key="variante.id"
                                    class="flex flex-wrap items-start justify-between gap-3 rounded-lg border border-kc-border bg-kc-surface-2 p-4"
                                >
                                    <div class="min-w-0">
                                        <p class="text-sm font-black text-kc-text">{{ variante.nom }}</p>
                                        <p v-if="variante.description" class="mt-1 text-sm leading-6 text-kc-text-muted">
                                            {{ variante.description }}
                                        </p>
                                        <p class="mt-1 text-xs font-bold text-kc-text-subtle">
                                            {{ variante.prix_formate }} ·
                                            {{ t('pages.prestataire.services.duration', { duree: variante.duree }) }}
                                        </p>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-2">
                                        <KcBadge :variant="variante.actif ? 'emerald' : 'stone'" dot>
                                            {{ variante.actif
                                                ? t('pages.prestataire.services.status.actif')
                                                : t('pages.prestataire.services.status.inactif') }}
                                        </KcBadge>

                                        <button
                                            type="button"
                                            :title="t('pages.prestataire.common.modify')"
                                            :aria-label="t('pages.prestataire.common.modify')"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-kc-border-strong bg-kc-surface text-kc-text-muted shadow-sm transition hover:border-kc-accent-border hover:text-kc-accent focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20"
                                            @click="editVariante(variante)"
                                        >
                                            <Pencil class="h-4 w-4" aria-hidden="true" />
                                        </button>

                                        <button
                                            type="button"
                                            :title="t('pages.prestataire.common.delete')"
                                            :aria-label="t('pages.prestataire.common.delete')"
                                            :disabled="varianteDeletingId !== null"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-kc-border-strong bg-kc-surface text-kc-text-muted shadow-sm transition hover:border-kc-accent-border hover:text-kc-accent focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20 disabled:opacity-60"
                                            @click="requestVarianteDeletion(variante)"
                                        >
                                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                    </div>
                                </li>
                            </ul>

                            <KcEmptyState
                                v-else
                                :title="t('pages.prestataire.services.variantes.empty_title')"
                                :description="t('pages.prestataire.services.variantes.empty_description')"
                            >
                                <template #icon>
                                    <Layers class="h-4 w-4" aria-hidden="true" />
                                </template>
                            </KcEmptyState>

                            <!-- Confirmation de suppression d'une variante -->
                            <KcAlert
                                v-if="varianteSuppression"
                                variant="error"
                                :title="t('pages.prestataire.common.delete_title')"
                            >
                                <p>
                                    {{ t('pages.prestataire.services.variantes.delete.message', { nom: varianteSuppression.nom }) }}
                                </p>

                                <div class="mt-3 flex flex-wrap items-center gap-3">
                                    <KcButton
                                        variant="danger"
                                        size="sm"
                                        :loading="varianteDeletingId === varianteSuppression.id"
                                        :disabled="varianteDeletingId !== null"
                                        @click="confirmVarianteDeletion"
                                    >
                                        {{ t('pages.prestataire.common.delete_confirm') }}
                                    </KcButton>
                                    <KcButton
                                        variant="outline"
                                        size="sm"
                                        :disabled="varianteDeletingId !== null"
                                        @click="cancelVarianteDeletion"
                                    >
                                        {{ t('pages.prestataire.common.cancel') }}
                                    </KcButton>
                                </div>
                            </KcAlert>

                            <!-- Formulaire d'ajout ou de modification d'une variante -->
                            <form
                                class="space-y-4 rounded-lg border border-kc-border bg-kc-surface-2 p-5"
                                @submit.prevent="saveVariante"
                            >
                                <h3 class="text-base font-black leading-tight text-kc-text">
                                    {{ varianteEditingId
                                        ? t('pages.prestataire.services.variantes.form.edit_title')
                                        : t('pages.prestataire.services.variantes.form.create_title') }}
                                </h3>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <KcInput
                                        id="variante_nom"
                                        v-model="varianteForm.nom"
                                        name="nom"
                                        type="text"
                                        maxlength="120"
                                        required
                                        :label="t('pages.prestataire.services.variantes.form.label_nom')"
                                        :placeholder="t('pages.prestataire.services.variantes.form.placeholder_nom')"
                                        :error="varianteForm.errors.nom"
                                    />

                                    <KcInput
                                        id="variante_prix"
                                        v-model.number="varianteForm.prix"
                                        name="prix"
                                        type="number"
                                        min="1"
                                        step="1"
                                        required
                                        placeholder="15000"
                                        :label="t('pages.prestataire.services.variantes.form.label_prix')"
                                        :error="varianteForm.errors.prix"
                                    />

                                    <KcInput
                                        id="variante_duree_minutes"
                                        v-model.number="varianteForm.duree_minutes"
                                        name="duree_minutes"
                                        type="number"
                                        min="5"
                                        max="1440"
                                        step="5"
                                        required
                                        placeholder="45"
                                        :label="t('pages.prestataire.services.variantes.form.label_duree')"
                                        :error="varianteForm.errors.duree_minutes"
                                    />

                                    <KcTextarea
                                        id="variante_description"
                                        v-model="varianteForm.description"
                                        name="description"
                                        :rows="2"
                                        maxlength="1000"
                                        :label="t('pages.prestataire.services.variantes.form.label_description')"
                                        :placeholder="t('pages.prestataire.services.variantes.form.placeholder_description')"
                                        :error="varianteForm.errors.description"
                                    />
                                </div>

                                <KcSwitch
                                    id="variante_actif"
                                    v-model="varianteForm.actif"
                                    :label="t('pages.prestataire.services.variantes.form.label_actif')"
                                />

                                <div class="flex flex-wrap items-center gap-3">
                                    <KcButton type="submit" variant="primary" :loading="varianteForm.processing" :disabled="varianteForm.processing">
                                        <Plus v-if="!varianteEditingId" class="h-4 w-4" aria-hidden="true" />
                                        {{ varianteEditingId
                                            ? t('pages.prestataire.common.save_changes')
                                            : t('pages.prestataire.services.variantes.form.submit_create') }}
                                    </KcButton>

                                    <KcButton
                                        v-if="varianteEditingId"
                                        variant="outline"
                                        :disabled="varianteForm.processing"
                                        @click="resetVariante"
                                    >
                                        {{ t('pages.prestataire.common.cancel_edit') }}
                                    </KcButton>
                                </div>
                            </form>
                        </div>

                        <template #footer>
                            <KcButton variant="outline" @click="closeVariantes">
                                {{ t('pages.prestataire.common.cancel') }}
                            </KcButton>
                        </template>
                    </KcModal>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
