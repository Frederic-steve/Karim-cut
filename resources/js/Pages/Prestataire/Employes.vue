<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2, UserPlus, Users, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { soumettreFormulaire } from '@/utils/formulaire.js';
import { t } from '@/utils/i18n';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcCheckbox from '@/Components/KcCheckbox.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcField from '@/Components/KcField.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcSelect from '@/Components/KcSelect.vue';
import KcTable from '@/Components/KcTable.vue';

const props = defineProps({
    employes: Array,
    services: Array,
});

const editingId = ref(null);
const pendingDeletion = ref(null);
const deletingId = ref(null);

const fieldClass = 'w-full rounded-lg border-kc-border-strong bg-kc-surface px-4 py-3 text-sm text-kc-text shadow-sm outline-none transition placeholder:text-kc-text-faint focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/10';

const form = useForm({
    nom: '',
    poste: '',
    telephone: '',
    statut: 'actif',
    services: [],
    email: '',
    password: '',
    password_confirmation: '',
    photo: null,
});

const catalogue = computed(() => props.employes ?? []);
const prestations = computed(() => props.services ?? []);
const photoPreview = ref(null);

function resetForm() {
    form.reset();
    form.clearErrors();
    editingId.value = null;
    photoPreview.value = null;
}

function edit(employe) {
    editingId.value = employe.id;
    form.nom = employe.nom;
    form.poste = employe.poste;
    form.telephone = employe.telephone ?? '';
    form.statut = employe.statut;
    form.services = [...(employe.services ?? [])];
    form.email = employe.email ?? '';
    form.password = '';
    form.password_confirmation = '';
    form.photo = null;
    photoPreview.value = employe.photo ?? null;
    form.clearErrors();
}

function onPhotoChange(event) {
    const file = event.target.files?.[0] ?? null;
    form.photo = file;
    photoPreview.value = file ? URL.createObjectURL(file) : null;
}

function toggleService(serviceId, checked) {
    const id = Number(serviceId);

    if (checked) {
        if (!form.services.includes(id)) {
            form.services = [...form.services, id];
        }

        return;
    }

    form.services = form.services.filter((idService) => idService !== id);
}

function save() {
    const options = {
        preserveScroll: true,
        onSuccess: resetForm,
    };

    if (editingId.value) {
        soumettreFormulaire(form, route('prestataire.employes.update', editingId.value), { ...options, method: 'PATCH' });

        return;
    }

    soumettreFormulaire(form, route('prestataire.employes.store'), { ...options, method: 'POST' });
}

/**
 * Suppression : deux temps. La premiere demande une confirmation explicite,
 * la seconde execute l'action irreversible.
 */
function requestDeletion(employe) {
    pendingDeletion.value = employe;
}

function cancelDeletion() {
    pendingDeletion.value = null;
}

function confirmDeletion() {
    if (!pendingDeletion.value) {
        return;
    }

    deletingId.value = pendingDeletion.value.id;

    router.delete(route('prestataire.employes.destroy', pendingDeletion.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            pendingDeletion.value = null;
        },
        onFinish: () => {
            deletingId.value = null;
        },
    });
}

function statutVariant(statut) {
    return statut === 'actif' ? 'emerald' : 'stone';
}

/**
 * Libelle traduit du statut d'un employe.
 */
function statutLabel(statut) {
    return statut === 'actif'
        ? t('pages.prestataire.employes.statut.actif')
        : t('pages.prestataire.employes.statut.inactif');
}

function scrollForm() {
    const cible = document.getElementById('formulaire-employe');

    if (cible) {
        cible.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}
</script>

<template>
    <Head :title="t('pages.prestataire.employes.head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.prestataire.employes.eyebrow')"
                :title="t('pages.prestataire.employes.title')"
                :subtitle="t('pages.prestataire.employes.subtitle')"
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
                    :title="editingId ? t('pages.prestataire.employes.form.edit_title') : t('pages.prestataire.employes.form.create_title')"
                    :subtitle="t('pages.prestataire.employes.form.subtitle')"
                    featured
                >
                    <template #header>
                        <div class="flex w-full flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-black leading-tight text-kc-text">
                                    {{ editingId ? t('pages.prestataire.employes.form.edit_title') : t('pages.prestataire.employes.form.create_title') }}
                                </h2>
                                <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ t('pages.prestataire.employes.form.subtitle') }}</p>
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

                    <form id="formulaire-employe" class="grid gap-5 md:grid-cols-2 xl:grid-cols-3" enctype="multipart/form-data" @submit.prevent="save">
                        <KcField :label="t('pages.prestataire.employes.form.label_nom')" for="nom" :error="form.errors.nom" required>
                            <input
                                id="nom"
                                v-model="form.nom"
                                name="nom"
                                type="text"
                                maxlength="120"
                                required
                                :placeholder="t('pages.prestataire.employes.form.placeholder_nom')"
                                :class="fieldClass"
                                :aria-invalid="form.errors.nom ? 'true' : undefined"
                            />
                        </KcField>

                        <KcField :label="t('pages.prestataire.employes.form.label_poste')" for="poste" :error="form.errors.poste" required>
                            <input
                                id="poste"
                                v-model="form.poste"
                                name="poste"
                                type="text"
                                maxlength="80"
                                required
                                :placeholder="t('pages.prestataire.employes.form.placeholder_poste')"
                                :class="fieldClass"
                                :aria-invalid="form.errors.poste ? 'true' : undefined"
                            />
                        </KcField>

                        <KcField :label="t('pages.prestataire.employes.form.label_telephone')" for="telephone" :error="form.errors.telephone">
                            <input
                                id="telephone"
                                v-model="form.telephone"
                                name="telephone"
                                type="tel"
                                maxlength="30"
                                :placeholder="t('pages.prestataire.employes.form.placeholder_telephone')"
                                :class="fieldClass"
                                :aria-invalid="form.errors.telephone ? 'true' : undefined"
                            />
                        </KcField>

                        <KcSelect
                            v-model="form.statut"
                            name="statut"
                            :label="t('pages.prestataire.employes.form.label_statut')"
                            :error="form.errors.statut"
                            required
                        >
                            <option value="actif">{{ t('pages.prestataire.employes.statut.actif') }}</option>
                            <option value="inactif">{{ t('pages.prestataire.employes.statut.inactif') }}</option>
                        </KcSelect>

                        <KcField :label="t('pages.prestataire.employes.form.label_photo')" for="photo" :error="form.errors.photo" :hint="t('pages.prestataire.employes.form.hint_photo')">
                            <input
                                id="photo"
                                name="photo"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full rounded-lg border border-kc-border-strong bg-kc-surface px-4 py-3 text-sm text-kc-text-muted shadow-sm transition file:mr-3 file:rounded-lg file:border-0 file:bg-kc-surface-3 file:px-3 file:py-2 file:text-sm file:font-bold file:text-kc-text-body hover:file:bg-kc-surface-4"
                                @change="onPhotoChange"
                            />
                            <img
                                v-if="photoPreview"
                                :src="photoPreview"
                                :alt="t('pages.prestataire.employes.form.alt_photo')"
                                class="mt-3 h-20 w-20 rounded-lg object-cover"
                            />
                        </KcField>

                        <fieldset class="md:col-span-2 xl:col-span-3">
                            <legend class="text-sm font-bold text-kc-text">{{ t('pages.prestataire.employes.form.legend_services') }}</legend>
                            <p class="mt-1 text-xs text-kc-text-subtle">
                                {{ t('pages.prestataire.employes.form.hint_services') }}
                            </p>

                            <div v-if="prestations.length" class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                <KcCheckbox
                                    v-for="service in prestations"
                                    :key="service.id"
                                    :model-value="form.services.includes(Number(service.id))"
                                    :label="service.nom"
                                    @update:model-value="toggleService(service.id, $event)"
                                />
                            </div>

                            <p v-else class="mt-3 text-sm text-kc-text-subtle">
                                {{ t('pages.prestataire.employes.form.empty_services') }}
                            </p>

                            <p v-if="form.errors.services" class="mt-2 text-sm text-kc-danger">
                                {{ form.errors.services }}
                            </p>
                        </fieldset>

                        <div class="md:col-span-2 xl:col-span-3">
                            <p class="text-sm font-bold text-kc-text">{{ t('pages.prestataire.employes.form.access_title') }}</p>
                            <p class="mt-1 text-xs text-kc-text-subtle">
                                {{ t('pages.prestataire.employes.form.access_description') }}
                            </p>

                            <div class="mt-3 grid gap-5 md:grid-cols-3">
                                <KcField :label="t('pages.prestataire.employes.form.label_email')" for="email" :error="form.errors.email">
                                    <input
                                        id="email"
                                        v-model="form.email"
                                        name="email"
                                        type="email"
                                        maxlength="255"
                                        autocomplete="off"
                                        :placeholder="t('pages.prestataire.employes.form.placeholder_email')"
                                        :class="fieldClass"
                                        :aria-invalid="form.errors.email ? 'true' : undefined"
                                    />
                                </KcField>

                                <KcField :label="t('pages.prestataire.employes.form.label_password')" for="password" :error="form.errors.password" :hint="t('pages.prestataire.employes.form.hint_password')">
                                    <input
                                        id="password"
                                        v-model="form.password"
                                        name="password"
                                        type="password"
                                        minlength="8"
                                        autocomplete="new-password"
                                        :class="fieldClass"
                                        :aria-invalid="form.errors.password ? 'true' : undefined"
                                    />
                                </KcField>

                                <KcField :label="t('pages.prestataire.employes.form.label_password_confirmation')" for="password_confirmation" :error="form.errors.password_confirmation">
                                    <input
                                        id="password_confirmation"
                                        v-model="form.password_confirmation"
                                        name="password_confirmation"
                                        type="password"
                                        minlength="8"
                                        autocomplete="new-password"
                                        :class="fieldClass"
                                        :aria-invalid="form.errors.password_confirmation ? 'true' : undefined"
                                    />
                                </KcField>
                            </div>
                        </div>

                        <div class="flex items-end">
                            <KcButton type="submit" variant="primary" :loading="form.processing" :disabled="form.processing">
                                <Plus v-if="!editingId && !form.processing" class="h-4 w-4" aria-hidden="true" />
                                {{ form.processing
                                    ? t('pages.prestataire.common.saving')
                                    : (editingId
                                        ? t('pages.prestataire.common.save_changes')
                                        : t('pages.prestataire.employes.form.submit_create')) }}
                            </KcButton>
                        </div>
                    </form>
                </KcCard>

                <section>
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <h2 class="text-lg font-black leading-tight text-kc-text">{{ t('pages.prestataire.employes.list_title') }}</h2>
                        <KcBadge variant="neutral">{{ catalogue.length }}</KcBadge>
                    </div>

                    <KcAlert
                        v-if="pendingDeletion"
                        variant="error"
                        :title="t('pages.prestataire.common.delete_title')"
                        class="mt-4"
                    >
                        <p>
                            {{ t('pages.prestataire.employes.delete.message', { nom: pendingDeletion.nom }) }}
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
                            <KcTable :caption="t('pages.prestataire.employes.table_caption')">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.employes.columns.employe') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.employes.columns.services') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.employes.columns.acces') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.employes.columns.status') }}</th>
                                        <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.employes.columns.actions') }}</th>
                                    </tr>
                                </template>

                                <tr v-for="employe in catalogue" :key="employe.id" class="align-top">
                                    <td class="px-4 py-4">
                                        <div class="flex items-center gap-3">
                                            <img
                                                v-if="employe.photo"
                                                :src="employe.photo"
                                                :alt="t('pages.prestataire.employes.alt_photo', { nom: employe.nom })"
                                                class="h-10 w-10 shrink-0 rounded-full object-cover"
                                            />
                                            <span
                                                v-else
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-kc-surface-3 text-xs font-black text-kc-text-muted"
                                                aria-hidden="true"
                                            >
                                                {{ employe.nom.slice(0, 2).toUpperCase() }}
                                            </span>
                                            <div>
                                                <p class="text-sm font-black text-kc-text">{{ employe.nom }}</p>
                                                <p class="text-xs text-kc-text-subtle">
                                                    {{ employe.poste }}<template v-if="employe.telephone"> · {{ employe.telephone }}</template>
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-body">
                                        <template v-if="employe.toutes_prestations">{{ t('pages.prestataire.employes.all_services') }}</template>
                                        <template v-else>{{ t('pages.prestataire.employes.services_count', { count: employe.services.length }) }}</template>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-body">
                                        <template v-if="employe.a_un_compte">{{ t('pages.prestataire.employes.account_created') }}</template>
                                        <template v-else>{{ t('pages.prestataire.employes.no_personal_access') }}</template>
                                    </td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="statutVariant(employe.statut)" dot>
                                            {{ statutLabel(employe.statut) }}
                                        </KcBadge>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <button
                                                type="button"
                                                :title="t('pages.prestataire.employes.modify_employe', { nom: employe.nom })"
                                                :aria-label="t('pages.prestataire.employes.modify_employe', { nom: employe.nom })"
                                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-kc-border-strong bg-kc-surface text-kc-text-muted shadow-sm transition hover:border-kc-accent-border hover:text-kc-accent focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20"
                                                @click="edit(employe)"
                                            >
                                                <Pencil class="h-4 w-4" aria-hidden="true" />
                                            </button>
                                            <button
                                                type="button"
                                                :title="t('pages.prestataire.employes.delete_employe', { nom: employe.nom })"
                                                :aria-label="t('pages.prestataire.employes.delete_employe', { nom: employe.nom })"
                                                :disabled="deletingId !== null"
                                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-kc-border-strong bg-kc-surface text-kc-text-muted shadow-sm transition hover:border-kc-accent-border hover:text-kc-accent focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20 disabled:opacity-60"
                                                @click="requestDeletion(employe)"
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
                                v-for="employe in catalogue"
                                :key="employe.id"
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <img
                                            v-if="employe.photo"
                                            :src="employe.photo"
                                            :alt="t('pages.prestataire.employes.alt_photo', { nom: employe.nom })"
                                            class="h-10 w-10 rounded-full object-cover"
                                        />
                                        <div>
                                            <h3 class="text-base font-black text-kc-text">{{ employe.nom }}</h3>
                                            <p class="text-xs text-kc-text-subtle">{{ employe.poste }}</p>
                                        </div>
                                    </div>
                                    <KcBadge :variant="statutVariant(employe.statut)" dot>
                                        {{ statutLabel(employe.statut) }}
                                    </KcBadge>
                                </div>

                                <p class="mt-3 text-sm text-kc-text-muted">
                                    <template v-if="employe.toutes_prestations">{{ t('pages.prestataire.employes.all_services') }}</template>
                                    <template v-else>{{ t('pages.prestataire.employes.services_count_authorized', { count: employe.services.length }) }}</template>
                                </p>

                                <div class="mt-4 flex items-center gap-2">
                                    <KcButton variant="outline" size="sm" @click="edit(employe)">
                                        <Pencil class="h-4 w-4" aria-hidden="true" />
                                        {{ t('pages.prestataire.common.modify') }}
                                    </KcButton>
                                    <KcButton
                                        variant="danger"
                                        size="sm"
                                        :disabled="deletingId !== null"
                                        @click="requestDeletion(employe)"
                                    >
                                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                                        {{ t('pages.prestataire.common.delete') }}
                                    </KcButton>
                                </div>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        class="mt-4"
                        :title="t('pages.prestataire.employes.empty_title')"
                        :description="t('pages.prestataire.employes.empty_description')"
                    >
                        <template #icon>
                            <Users class="h-4 w-4" aria-hidden="true" />
                        </template>
                        <template #action>
                            <KcButton variant="primary" size="lg" @click="scrollForm">
                                <UserPlus class="h-4 w-4" aria-hidden="true" />
                                {{ t('pages.prestataire.employes.add') }}
                            </KcButton>
                        </template>
                    </KcEmptyState>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
