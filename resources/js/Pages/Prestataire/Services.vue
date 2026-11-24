<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ImagePlus, Pencil, Plus, Scissors, Trash2, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';
import { soumettreFormulaire } from '@/utils/formulaire.js';
import { t } from '@/utils/i18n';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcField from '@/Components/KcField.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcSelect from '@/Components/KcSelect.vue';
import KcTable from '@/Components/KcTable.vue';
import { pushToast } from '@/utils/toaster';

const props = defineProps({
    services: Array,
    accepteDomicile: Boolean,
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
});

const fieldClass = 'w-full rounded-lg border-kc-border-strong bg-kc-surface px-4 py-3 text-sm text-kc-text shadow-sm outline-none transition placeholder:text-kc-text-faint focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/10';

const catalogue = computed(() => props.services ?? []);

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
                        <KcField
                            :label="t('pages.prestataire.services.form.label_nom')"
                            for="nom_service"
                            :error="form.errors.nom_service"
                            required
                        >
                            <input
                                id="nom_service"
                                v-model="form.nom_service"
                                name="nom_service"
                                type="text"
                                maxlength="120"
                                required
                                :placeholder="t('pages.prestataire.services.form.placeholder_nom')"
                                :class="fieldClass"
                                :aria-invalid="form.errors.nom_service ? 'true' : undefined"
                            />
                        </KcField>

                        <KcField
                            :label="t('pages.prestataire.services.form.label_prix')"
                            for="prix"
                            :error="form.errors.prix"
                            required
                        >
                            <input
                                id="prix"
                                v-model.number="form.prix"
                                name="prix"
                                type="number"
                                min="1"
                                step="1"
                                required
                                placeholder="15000"
                                :class="fieldClass"
                                :aria-invalid="form.errors.prix ? 'true' : undefined"
                            />
                        </KcField>

                        <KcField
                            :label="t('pages.prestataire.services.form.label_duree')"
                            for="duree_minutes"
                            :error="form.errors.duree_minutes"
                            required
                        >
                            <input
                                id="duree_minutes"
                                v-model.number="form.duree_minutes"
                                name="duree_minutes"
                                type="number"
                                min="5"
                                max="1440"
                                step="5"
                                required
                                placeholder="30"
                                :class="fieldClass"
                                :aria-invalid="form.errors.duree_minutes ? 'true' : undefined"
                            />
                        </KcField>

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

                        <KcField
                            class="md:col-span-2"
                            :label="t('pages.prestataire.services.form.label_description')"
                            for="description"
                            :error="form.errors.description"
                        >
                            <textarea
                                id="description"
                                v-model="form.description"
                                name="description"
                                rows="2"
                                maxlength="2000"
                                :placeholder="t('pages.prestataire.services.form.placeholder_description')"
                                :class="`${fieldClass} leading-6`"
                                :aria-invalid="form.errors.description ? 'true' : undefined"
                            ></textarea>
                        </KcField>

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
                                    <KcField :label="t('pages.prestataire.services.form.label_image')" for="image" :error="form.errors.image">
                                        <input
                                            id="image"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            class="block w-full rounded-lg border border-kc-border-strong bg-kc-surface px-4 py-3 text-sm text-kc-text-muted shadow-sm transition file:mr-3 file:rounded-lg file:border-0 file:bg-kc-surface-3 file:px-3 file:py-2 file:text-sm file:font-bold file:text-kc-text-body hover:file:bg-kc-surface-4"
                                            @change="choisirImage"
                                        />
                                    </KcField>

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
                        <KcBadge variant="neutral">{{ catalogue.length }}</KcBadge>
                    </div>

                    <KcAlert
                        v-if="pendingDeletion"
                        variant="error"
                        :title="t('pages.prestataire.common.delete_title')"
                        class="mt-4"
                    >
                        <p>
                            {{ t('pages.prestataire.services.delete.message', { nom: pendingDeletion.nom }) }}
                        </p>
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <KcButton
                                variant="danger"
                                size="sm"
                                :loading="deletingId === pendingDeletion.id"
                                :disabled="deletingId !== null"
                                @click="confirmDeletion"
                            >
                                {{ t('pages.prestataire.common.delete_confirm') }}
                            </KcButton>
                            <KcButton
                                variant="outline"
                                size="sm"
                                :disabled="deletingId !== null"
                                @click="cancelDeletion"
                            >
                                {{ t('pages.prestataire.common.cancel') }}
                            </KcButton>
                        </div>
                    </KcAlert>

                    <template v-if="catalogue.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="mt-4 hidden md:block">
                            <KcTable :caption="t('pages.prestataire.services.table_caption')">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.services.columns.service') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.services.columns.duree') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.services.columns.lieu') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.services.columns.price') }}</th>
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
                                    <td class="px-4 py-4 text-sm text-kc-text-body">{{ t('pages.prestataire.services.duration', { duree: service.duree }) }}</td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="service.type === 'domicile' ? 'amber' : 'rose'">
                                            {{ typeLabel(service.type) }}
                                        </KcBadge>
                                    </td>
                                    <td class="px-4 py-4 text-sm font-black text-kc-text">{{ service.prix_formate }}</td>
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
                                    </div>

                                    <div class="mt-4 flex items-center gap-2">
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
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
