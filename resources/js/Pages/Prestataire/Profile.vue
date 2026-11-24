<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Camera, Check, CircleDashed, ImagePlus, MapPin, Save, Store, Trash2, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';
import { soumettreFormulaire } from '@/utils/formulaire.js';
import { t } from '@/utils/i18n';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcCheckbox from '@/Components/KcCheckbox.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcField from '@/Components/KcField.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcProgress from '@/Components/KcProgress.vue';
import KcSelect from '@/Components/KcSelect.vue';

const props = defineProps({ profile: Object });
const page = usePage();
const form = useForm({
    nom_salon: props.profile.nom_salon ?? '',
    type_professionnel: props.profile.type_professionnel ?? '',
    bio: props.profile.bio ?? '',
    telephone_salon: props.profile.telephone_salon ?? '',
    ville: props.profile.ville ?? '',
    quartier: props.profile.quartier ?? '',
    adresse_salon: props.profile.adresse_salon ?? '',
    accepte_domicile: Boolean(props.profile.accepte_domicile),
    photo_vitrine: null,
    supprimer_photo_vitrine: false,
    photos: [],
    supprimer_photos: [],
});

const visiblePhotos = computed(() => (props.profile.photos ?? []).filter((photo) => !form.supprimer_photos.includes(photo.path)));
const galleryRemaining = computed(() => Math.max(0, 8 - visiblePhotos.value.length - form.photos.length));

const fieldClass = 'w-full rounded-lg border-kc-border-strong bg-kc-surface px-4 py-3 text-sm text-kc-text shadow-sm outline-none transition placeholder:text-kc-text-faint focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/10';

const coverPreviewUrl = ref(null);

function revokeCoverPreview() {
    if (coverPreviewUrl.value) {
        URL.revokeObjectURL(coverPreviewUrl.value);
        coverPreviewUrl.value = null;
    }
}

function chooseCoverPhoto(event) {
    const file = event.target.files?.[0] ?? null;
    form.photo_vitrine = file;
    form.supprimer_photo_vitrine = false;
    revokeCoverPreview();
    if (file) {
        coverPreviewUrl.value = URL.createObjectURL(file);
    }
}

function removeCoverPhoto() {
    form.supprimer_photo_vitrine = true;
    form.photo_vitrine = null;
    revokeCoverPreview();
}

function cancelCoverRemoval() {
    form.supprimer_photo_vitrine = false;
}

onBeforeUnmount(revokeCoverPreview);

function choosePhotos(event) {
    form.photos = [...(event.target.files ?? [])];
}

function removePhoto(path) {
    if (!form.supprimer_photos.includes(path)) form.supprimer_photos.push(path);
}

function undoRemovePhoto(path) {
    form.supprimer_photos = form.supprimer_photos.filter((item) => item !== path);
}

/**
 * Avancement de la fiche : chaque element est verifie dans l'etat reel du
 * formulaire, aucune information n'est inventee.
 */
const completionSteps = computed(() => [
    { label: t('pages.prestataire.profile.steps.salon_name'), done: form.nom_salon.trim() !== '' },
    { label: t('pages.prestataire.profile.steps.speciality'), done: form.type_professionnel !== '' },
    { label: t('pages.prestataire.profile.steps.cover_photo'), done: Boolean(form.photo_vitrine) || (Boolean(props.profile.photo_vitrine) && !form.supprimer_photo_vitrine) },
    { label: t('pages.prestataire.profile.steps.gallery'), done: visiblePhotos.value.length > 0 || form.photos.length > 0 },
    { label: t('pages.prestataire.profile.steps.city'), done: form.ville.trim() !== '' },
    { label: t('pages.prestataire.profile.steps.district'), done: form.quartier.trim() !== '' },
    { label: t('pages.prestataire.profile.steps.address'), done: form.adresse_salon.trim() !== '' },
    { label: t('pages.prestataire.profile.steps.bio'), done: form.bio.trim() !== '' },
    { label: t('pages.prestataire.profile.steps.phone'), done: form.telephone_salon.trim() !== '' },
]);

const completedSteps = computed(() => completionSteps.value.filter((step) => step.done).length);

/**
 * Champs exiges par le serveur. La verification est faite ici pour eviter un
 * aller-retour inutile : le serveur reste la seule autorite, il revalide
 * chaque champ a la reception.
 */
const champsRequis = computed(() => [
    { champ: 'nom_salon', label: t('pages.prestataire.profile.required.salon_name') },
    { champ: 'type_professionnel', label: t('pages.prestataire.profile.required.speciality') },
    { champ: 'ville', label: t('pages.prestataire.profile.required.city') },
]);

const champsManquants = computed(() =>
    champsRequis.value.filter((item) => String(form[item.champ] ?? '').trim() === '')
);

const tentativeEnvoi = ref(false);

function saveProfile() {
    form.clearErrors();

    if (champsManquants.value.length > 0) {
        tentativeEnvoi.value = true;
        champsManquants.value.forEach((item) => {
            form.setError(item.champ, t('pages.prestataire.profile.required.error', { champ: item.label }));
        });

        return;
    }

    tentativeEnvoi.value = false;

    soumettreFormulaire(form, route('prestataire.profil.update'), {
        method: 'PATCH',
        preserveScroll: true,
        onSuccess: () => {
            // Le message de confirmation est affiche par le toaster (middleware flash).
        },
        onError: () => {
            // Les erreurs de validation restent visibles sous chaque champ.
        },
    });
}
</script>

<template>
    <Head :title="t('pages.prestataire.profile.head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.prestataire.profile.eyebrow')"
                :title="t('pages.prestataire.profile.title')"
                :subtitle="t('pages.prestataire.profile.subtitle')"
            >
                <template #actions>
                    <Link
                        :href="props.profile.statut_validation === 'valide' ? route('client.prestataire.show', page.props.auth.user.id) : route('prestataire.profil.apercu')"
                        :target="props.profile.statut_validation === 'valide' ? '_blank' : undefined"
                        class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-lg border border-kc-border-strong bg-kc-surface px-4 py-2.5 text-sm font-bold text-kc-text-body shadow-sm transition hover:bg-kc-surface-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20"
                    >
                        {{ props.profile.statut_validation === 'valide' ? t('pages.prestataire.profile.view_public') : t('pages.prestataire.profile.preview') }}
                    </Link>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-5xl space-y-8 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <KcAlert
                    variant="warning"
                    :title="props.profile.statut_validation === 'valide' ? t('pages.prestataire.profile.published_title') : t('pages.prestataire.profile.pending_title')"
                >
                    {{ t('pages.prestataire.profile.alert_message') }}
                </KcAlert>

                <KcAlert
                    v-if="tentativeEnvoi && champsManquants.length"
                    variant="error"
                    :title="t('pages.prestataire.profile.missing_fields_title')"
                >
                    {{ t('pages.prestataire.profile.missing_fields_message', { champs: champsManquants.map((item) => item.label).join(', ') }) }}
                </KcAlert>

                <KcCard
                    :title="t('pages.prestataire.profile.progress.title')"
                    :subtitle="t('pages.prestataire.profile.progress.subtitle')"
                >
                    <KcProgress
                        :value="completedSteps"
                        :max="completionSteps.length"
                        :label="t('pages.prestataire.profile.progress.label')"
                        :tone="completedSteps === completionSteps.length ? 'success' : 'brand'"
                    />

                    <ul class="mt-5 grid gap-2 sm:grid-cols-2">
                        <li
                            v-for="step in completionSteps"
                            :key="step.label"
                            class="flex items-center gap-2 text-sm"
                            :class="step.done ? 'text-kc-success' : 'text-kc-text-muted'"
                        >
                            <Check v-if="step.done" class="h-4 w-4 shrink-0" aria-hidden="true" />
                            <CircleDashed v-else class="h-4 w-4 shrink-0 text-kc-text-faint" aria-hidden="true" />
                            <span>{{ step.label }}</span>
                        </li>
                    </ul>
                </KcCard>

                <form class="space-y-9" enctype="multipart/form-data" @submit.prevent="saveProfile">
                    <KcCard :title="t('pages.prestataire.profile.identification.title')" :subtitle="t('pages.prestataire.profile.identification.subtitle')">
                        <div class="grid gap-5 sm:grid-cols-2">
                            <KcField
                                :label="t('pages.prestataire.profile.fields.label_salon_name')"
                                for="nom_salon"
                                :error="form.errors.nom_salon"
                                required
                            >
                                <input
                                    id="nom_salon"
                                    v-model="form.nom_salon"
                                    name="nom_salon"
                                    type="text"
                                    maxlength="160"
                                    required
                                    :placeholder="t('pages.prestataire.profile.fields.placeholder_salon_name')"
                                    :class="fieldClass"
                                    :aria-invalid="form.errors.nom_salon ? 'true' : undefined"
                                />
                            </KcField>

                            <KcSelect
                                v-model="form.type_professionnel"
                                name="type_professionnel"
                                :label="t('pages.prestataire.profile.fields.label_speciality')"
                                :placeholder="t('pages.prestataire.profile.fields.placeholder_speciality')"
                                :error="form.errors.type_professionnel"
                                required
                            >
                                <option value="coiffeur">{{ t('pages.prestataire.profile.types.coiffeur') }}</option>
                                <option value="coiffeuse">{{ t('pages.prestataire.profile.types.coiffeuse') }}</option>
                                <option value="barbier">{{ t('pages.prestataire.profile.types.barbier') }}</option>
                                <option value="salon_beaute">{{ t('pages.prestataire.profile.types.salon_beaute') }}</option>
                            </KcSelect>

                            <KcField
                                :label="t('pages.prestataire.profile.fields.label_phone')"
                                for="telephone_salon"
                                :error="form.errors.telephone_salon"
                            >
                                <input
                                    id="telephone_salon"
                                    v-model="form.telephone_salon"
                                    name="telephone_salon"
                                    type="tel"
                                    maxlength="30"
                                    autocomplete="tel"
                                    :placeholder="t('pages.prestataire.profile.fields.placeholder_phone')"
                                    :class="fieldClass"
                                    :aria-invalid="form.errors.telephone_salon ? 'true' : undefined"
                                />
                            </KcField>

                            <div>
                                <div class="flex items-end pb-1">
                                    <KcCheckbox
                                        v-model="form.accepte_domicile"
                                        name="accepte_domicile"
                                        :label="t('pages.prestataire.profile.fields.label_accept_home')"
                                    />
                                </div>
                                <p v-if="form.errors.accepte_domicile" class="mt-2 text-sm text-kc-danger">
                                    {{ form.errors.accepte_domicile }}
                                </p>
                            </div>

                            <KcField
                                class="sm:col-span-2"
                                :label="t('pages.prestataire.profile.fields.label_bio')"
                                for="bio"
                                :error="form.errors.bio"
                            >
                                <textarea
                                    id="bio"
                                    v-model="form.bio"
                                    name="bio"
                                    rows="4"
                                    maxlength="2000"
                                    :placeholder="t('pages.prestataire.profile.fields.placeholder_bio')"
                                    :class="`${fieldClass} leading-6`"
                                    :aria-invalid="form.errors.bio ? 'true' : undefined"
                                ></textarea>
                            </KcField>
                        </div>
                    </KcCard>

                    <KcCard>
                        <template #header>
                            <div class="flex items-start gap-3">
                                <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-kc-accent" aria-hidden="true" />
                                <div>
                                    <h2 class="text-lg font-black leading-tight text-kc-text">{{ t('pages.prestataire.profile.location.title') }}</h2>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ t('pages.prestataire.profile.location.subtitle') }}</p>
                                </div>
                            </div>
                        </template>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <KcField
                                :label="t('pages.prestataire.profile.fields.label_city')"
                                for="ville"
                                :error="form.errors.ville"
                                required
                            >
                                <input
                                    id="ville"
                                    v-model="form.ville"
                                    name="ville"
                                    type="text"
                                    maxlength="100"
                                    required
                                    :placeholder="t('pages.prestataire.profile.fields.placeholder_city')"
                                    :class="fieldClass"
                                    :aria-invalid="form.errors.ville ? 'true' : undefined"
                                />
                            </KcField>

                            <KcField
                                :label="t('pages.prestataire.profile.fields.label_district')"
                                for="quartier"
                                :error="form.errors.quartier"
                            >
                                <input
                                    id="quartier"
                                    v-model="form.quartier"
                                    name="quartier"
                                    type="text"
                                    maxlength="100"
                                    :placeholder="t('pages.prestataire.profile.fields.placeholder_district')"
                                    :class="fieldClass"
                                    :aria-invalid="form.errors.quartier ? 'true' : undefined"
                                />
                            </KcField>

                            <KcField
                                class="sm:col-span-2"
                                :label="t('pages.prestataire.profile.fields.label_address')"
                                for="adresse_salon"
                                :error="form.errors.adresse_salon"
                            >
                                <textarea
                                    id="adresse_salon"
                                    v-model="form.adresse_salon"
                                    name="adresse_salon"
                                    rows="2"
                                    maxlength="255"
                                    :placeholder="t('pages.prestataire.profile.fields.placeholder_address')"
                                    :class="`${fieldClass} leading-6`"
                                    :aria-invalid="form.errors.adresse_salon ? 'true' : undefined"
                                ></textarea>
                            </KcField>
                        </div>
                    </KcCard>

                    <KcCard>
                        <template #header>
                            <div class="flex items-start gap-3">
                                <Camera class="mt-0.5 h-4 w-4 shrink-0 text-kc-accent" aria-hidden="true" />
                                <div>
                                    <h2 class="text-lg font-black leading-tight text-kc-text">{{ t('pages.prestataire.profile.photos.title') }}</h2>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ t('pages.prestataire.profile.photos.subtitle') }}</p>
                                </div>
                            </div>
                        </template>

                        <div class="space-y-6">
                            <div class="grid gap-5 sm:grid-cols-[12rem_1fr] sm:items-center">
                                <div class="aspect-[4/3] overflow-hidden rounded-lg bg-kc-surface-3">
                                    <img v-if="coverPreviewUrl" :src="coverPreviewUrl" :alt="t('pages.prestataire.profile.fields.alt_cover_preview')" class="h-full w-full object-cover" />
                                    <img v-else-if="props.profile.photo_vitrine && !form.supprimer_photo_vitrine" :src="props.profile.photo_vitrine" :alt="t('pages.prestataire.profile.fields.alt_cover')" class="h-full w-full object-cover" />
                                    <div v-else class="flex h-full items-center justify-center text-kc-text-faint">
                                        <Store class="h-4 w-4" aria-hidden="true" />
                                    </div>
                                </div>
                                <div>
                                    <KcField :label="t('pages.prestataire.profile.fields.label_cover')" for="photo_vitrine" :error="form.errors.photo_vitrine">
                                        <input
                                            id="photo_vitrine"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            class="block w-full rounded-lg border border-kc-border-strong bg-kc-surface px-4 py-3 text-sm text-kc-text-muted shadow-sm transition file:mr-3 file:rounded-lg file:border-0 file:bg-kc-surface-3 file:px-3 file:py-2 file:text-sm file:font-bold file:text-kc-text-body hover:file:bg-kc-surface-4"
                                            @change="chooseCoverPhoto"
                                        />
                                    </KcField>

                                    <button v-if="props.profile.photo_vitrine && !form.supprimer_photo_vitrine" type="button" class="mt-3 text-xs font-bold text-kc-accent underline underline-offset-4 transition hover:text-kc-accent-strong" @click="removeCoverPhoto">
                                        {{ t('pages.prestataire.profile.fields.remove_cover') }}
                                    </button>
                                    <button v-else-if="form.supprimer_photo_vitrine" type="button" class="mt-3 text-xs font-bold text-kc-text-muted underline underline-offset-4 transition hover:text-kc-text" @click="cancelCoverRemoval">
                                        {{ t('pages.prestataire.profile.fields.cancel_remove') }}
                                    </button>
                                </div>
                            </div>

                            <div class="border-t border-kc-border pt-6">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <h3 class="text-sm font-black text-kc-text">{{ t('pages.prestataire.profile.gallery.title') }}</h3>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ t('pages.prestataire.profile.gallery.summary', { count: visiblePhotos.length, remaining: galleryRemaining }) }}</p>
                                    </div>
                                    <ImagePlus class="h-4 w-4 text-kc-accent" aria-hidden="true" />
                                </div>

                                <div v-if="visiblePhotos.length" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                    <figure v-for="photo in visiblePhotos" :key="photo.path" class="group relative aspect-square overflow-hidden rounded-lg bg-kc-surface-3">
                                        <img :src="photo.url" :alt="t('pages.prestataire.profile.gallery.alt_photo')" class="h-full w-full object-cover" />
                                        <button type="button" :aria-label="t('pages.prestataire.profile.gallery.remove_label')" :title="t('pages.prestataire.profile.gallery.remove_title')" class="absolute right-2 top-2 rounded-lg bg-kc-surface/90 p-2 text-kc-text-body shadow transition hover:text-kc-accent" @click="removePhoto(photo.path)">
                                            <Trash2 class="h-4 w-4" aria-hidden="true" />
                                        </button>
                                    </figure>
                                </div>

                                <KcEmptyState
                                    v-else
                                    class="mt-4"
                                    :title="t('pages.prestataire.profile.gallery.empty_title')"
                                    :description="t('pages.prestataire.profile.gallery.empty_description')"
                                >
                                    <template #icon>
                                        <ImagePlus class="h-4 w-4" aria-hidden="true" />
                                    </template>
                                </KcEmptyState>

                                <div v-if="form.supprimer_photos.length" class="mt-3 flex flex-wrap gap-2">
                                    <button v-for="(path, index) in form.supprimer_photos" :key="path" type="button" :aria-label="t('pages.prestataire.profile.gallery.cancel_deletion', { number: index + 1 })" class="inline-flex items-center gap-1 rounded-lg bg-kc-accent-soft px-3 py-1 text-xs font-bold text-kc-accent-strong transition hover:bg-kc-accent-soft" @click="undoRemovePhoto(path)">
                                        {{ t('pages.prestataire.profile.gallery.marked') }}
                                        <X class="h-4 w-4" aria-hidden="true" />
                                    </button>
                                </div>

                                <p v-if="form.errors.supprimer_photos" class="mt-3 text-sm text-kc-danger">
                                    {{ form.errors.supprimer_photos }}
                                </p>

                                <div class="mt-4">
                                    <KcField :label="t('pages.prestataire.profile.fields.label_add_photos')" for="photos" :error="form.errors.photos">
                                        <input
                                            id="photos"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            multiple
                                            :disabled="galleryRemaining === 0"
                                            class="block w-full rounded-lg border border-kc-border-strong bg-kc-surface px-4 py-3 text-sm text-kc-text-muted shadow-sm transition file:mr-3 file:rounded-lg file:border-0 file:bg-kc-surface-3 file:px-3 file:py-2 file:text-sm file:font-bold file:text-kc-text-body hover:file:bg-kc-surface-4 disabled:opacity-50"
                                            @change="choosePhotos"
                                        />
                                    </KcField>
                                    <p v-if="form.photos.length" class="mt-2 text-xs text-kc-text-subtle">{{ form.photos.map((photo) => photo.name).join(' · ') }}</p>
                                    <p v-for="(photo, index) in form.photos" :key="`${photo.name}-${index}`" class="mt-1 text-xs text-kc-accent">{{ form.errors[`photos.${index}`] }}</p>
                                </div>
                            </div>
                        </div>
                    </KcCard>

                    <div class="flex flex-col-reverse justify-between gap-4 sm:flex-row sm:items-center">
                        <p class="text-xs text-kc-text-subtle">{{ t('pages.prestataire.profile.save_hint') }}</p>
                        <KcButton type="submit" variant="primary" size="lg" :loading="form.processing" :disabled="form.processing">
                            <Save v-if="!form.processing" class="h-4 w-4" aria-hidden="true" />
                            {{ form.processing ? t('pages.prestataire.common.saving') : t('pages.prestataire.profile.save') }}
                        </KcButton>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
