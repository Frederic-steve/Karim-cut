<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { FolderTree, LayoutDashboard, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcInput from '@/Components/KcInput.vue';
import KcModal from '@/Components/KcModal.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcSwitch from '@/Components/KcSwitch.vue';
import KcTable from '@/Components/KcTable.vue';
import KcTextarea from '@/Components/KcTextarea.vue';
import { pushToast } from '@/utils/toaster';
import { t } from '@/utils/i18n';

const props = defineProps({
    categories: Array,
});

const page = usePage();

/** Erreur de suppression (categorie encore rattachee a des prestations). */
const deleteError = computed(() => page.props.errors?.categorie ?? null);

/** Categorie en cours de modification (null = pas de modification). */
const editingId = ref(null);

/** Categorie dont la suppression est en attente de confirmation. */
const pendingDeletion = ref(null);
const deletingId = ref(null);

const createForm = useForm({
    nom: '',
    description: '',
    ordre: 0,
    actif: true,
});

const editForm = useForm({
    nom: '',
    description: '',
    ordre: 0,
    actif: true,
});

/**
 * Une categorie ne peut pas etre supprimee tant que des prestations y sont
 * rattachees : le serveur refuse l'action. Le compteur affiché vient des
 * donnees reelles, jamais d'une estimation.
 */
function servicesLabel(count) {
    return count === 1
        ? t('pages.superadmin.categories.services_count_one')
        : t('pages.superadmin.categories.services_count_many', { count });
}

function create() {
    createForm.post(route('super-admin.categories.store'), {
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset();
            createForm.clearErrors();
        },
    });
}

function openEdition(categorie) {
    editingId.value = categorie.id;
    editForm.nom = categorie.nom;
    editForm.description = categorie.description ?? '';
    editForm.ordre = categorie.ordre;
    editForm.actif = categorie.actif;
    editForm.clearErrors();
}

function cancelEdition() {
    editingId.value = null;
    editForm.reset();
    editForm.clearErrors();
}

function update() {
    if (!editingId.value) {
        return;
    }

    editForm.patch(route('super-admin.categories.update', editingId.value), {
        preserveScroll: true,
        onSuccess: () => {
            cancelEdition();
        },
    });
}

function requestDeletion(categorie) {
    pendingDeletion.value = categorie;
}

function cancelDeletion() {
    pendingDeletion.value = null;
}

function confirmDeletion() {
    if (!pendingDeletion.value) {
        return;
    }

    deletingId.value = pendingDeletion.value.id;

    router.delete(route('super-admin.categories.destroy', pendingDeletion.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            pendingDeletion.value = null;
        },
        onError: () => {
            pushToast('error', t('pages.superadmin.categories.error_delete'));
        },
        onFinish: () => {
            deletingId.value = null;
        },
    });
}
</script>

<template>
    <Head :title="t('pages.superadmin.categories.page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.superadmin.eyebrow')"
                :title="t('pages.superadmin.categories.title')"
                :subtitle="t('pages.superadmin.categories.subtitle')"
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.dashboard')">
                        <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.superadmin.categories.action_dashboard') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <KcCard
                    :title="t('pages.superadmin.categories.form.create_title')"
                    :subtitle="t('pages.superadmin.categories.subtitle')"
                    featured
                >
                    <form class="grid gap-5 md:grid-cols-2 xl:grid-cols-4" @submit.prevent="create">
                        <KcInput
                            id="categorie-nom"
                            v-model="createForm.nom"
                            name="nom"
                            type="text"
                            maxlength="100"
                            required
                            :label="t('pages.superadmin.categories.form.label_nom')"
                            :placeholder="t('pages.superadmin.categories.form.placeholder_nom')"
                            :error="createForm.errors.nom"
                        />

                        <KcInput
                            id="categorie-ordre"
                            v-model.number="createForm.ordre"
                            name="ordre"
                            type="number"
                            min="0"
                            max="9999"
                            step="1"
                            :label="t('pages.superadmin.categories.form.label_ordre')"
                            :hint="t('pages.superadmin.categories.form.hint_ordre')"
                            :error="createForm.errors.ordre"
                        />

                        <KcTextarea
                            id="categorie-description"
                            v-model="createForm.description"
                            name="description"
                            class="md:col-span-2 xl:col-span-2"
                            :rows="2"
                            maxlength="1000"
                            :label="t('pages.superadmin.categories.form.label_description')"
                            :placeholder="t('pages.superadmin.categories.form.placeholder_description')"
                            :error="createForm.errors.description"
                        />

                        <div class="md:col-span-2 xl:col-span-4">
                            <KcSwitch
                                id="categorie-actif"
                                v-model="createForm.actif"
                                :label="t('pages.superadmin.categories.form.label_actif')"
                                :description="t('pages.superadmin.categories.form.hint_actif')"
                            />
                        </div>

                        <div class="flex items-end">
                            <KcButton type="submit" variant="primary" size="lg" :loading="createForm.processing" :disabled="createForm.processing">
                                <Plus class="h-4 w-4" aria-hidden="true" />
                                {{ t('pages.superadmin.categories.form.submit_create') }}
                            </KcButton>
                        </div>
                    </form>
                </KcCard>

                <section :aria-label="t('pages.superadmin.categories.columns.category')">
                    <template v-if="props.categories && props.categories.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable :caption="t('pages.superadmin.categories.caption')">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.categories.columns.category') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.categories.columns.services') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.categories.columns.status') }}</th>
                                        <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.categories.columns.actions') }}</th>
                                    </tr>
                                </template>

                                <tr v-for="categorie in props.categories" :key="categorie.id" class="align-top transition hover:bg-kc-surface-2">
                                    <td class="px-4 py-4">
                                        <p class="text-sm font-black text-kc-text">{{ categorie.nom }}</p>
                                        <p v-if="categorie.description" class="mt-1 max-w-md text-sm leading-6 text-kc-text-muted">
                                            {{ categorie.description }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-body">{{ servicesLabel(categorie.services) }}</td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="categorie.actif ? 'emerald' : 'stone'" dot>
                                            {{ categorie.actif
                                                ? t('pages.superadmin.categories.status_active')
                                                : t('pages.superadmin.categories.status_inactive') }}
                                        </KcBadge>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <button
                                                type="button"
                                                :title="t('pages.superadmin.categories.action_edit')"
                                                :aria-label="t('pages.superadmin.categories.action_edit')"
                                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-kc-border-strong bg-kc-surface text-kc-text-muted shadow-sm transition hover:border-kc-accent-border hover:text-kc-accent focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20"
                                                @click="openEdition(categorie)"
                                            >
                                                <Pencil class="h-4 w-4" aria-hidden="true" />
                                            </button>
                                            <button
                                                type="button"
                                                :title="t('pages.superadmin.categories.action_delete')"
                                                :aria-label="t('pages.superadmin.categories.action_delete')"
                                                :disabled="deletingId !== null"
                                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-kc-border-strong bg-kc-surface text-kc-text-muted shadow-sm transition hover:border-kc-accent-border hover:text-kc-accent focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20 disabled:opacity-60"
                                                @click="requestDeletion(categorie)"
                                            >
                                                <Trash2 class="h-4 w-4" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="space-y-4 md:hidden">
                            <article
                                v-for="categorie in props.categories"
                                :key="categorie.id"
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-base font-black text-kc-text">{{ categorie.nom }}</p>
                                        <p v-if="categorie.description" class="mt-1 text-sm leading-6 text-kc-text-muted">
                                            {{ categorie.description }}
                                        </p>
                                    </div>

                                    <KcBadge :variant="categorie.actif ? 'emerald' : 'stone'" dot>
                                        {{ categorie.actif
                                            ? t('pages.superadmin.categories.status_active')
                                            : t('pages.superadmin.categories.status_inactive') }}
                                    </KcBadge>
                                </div>

                                <p class="mt-3 text-sm text-kc-text-body">{{ servicesLabel(categorie.services) }}</p>

                                <div class="mt-4 flex items-center gap-2">
                                    <KcButton variant="outline" size="sm" @click="openEdition(categorie)">
                                        <Pencil class="h-4 w-4" aria-hidden="true" />
                                        {{ t('pages.superadmin.categories.action_edit') }}
                                    </KcButton>
                                    <KcButton
                                        variant="danger"
                                        size="sm"
                                        :disabled="deletingId !== null"
                                        @click="requestDeletion(categorie)"
                                    >
                                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                                        {{ t('pages.superadmin.categories.action_delete') }}
                                    </KcButton>
                                </div>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        :title="t('pages.superadmin.categories.empty_title')"
                        :description="t('pages.superadmin.categories.empty_description')"
                    >
                        <template #icon>
                            <FolderTree class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </section>
            </div>
        </div>

        <!-- Edition d'une categorie -->
        <KcModal
            :open="editingId !== null"
            :title="t('pages.superadmin.categories.form.edit_title')"
            size="lg"
            @close="cancelEdition"
        >
            <form id="formulaire-categorie" class="grid gap-5 md:grid-cols-2" @submit.prevent="update">
                <KcInput
                    id="edition-categorie-nom"
                    v-model="editForm.nom"
                    name="nom"
                    type="text"
                    maxlength="100"
                    required
                    :label="t('pages.superadmin.categories.form.label_nom')"
                    :placeholder="t('pages.superadmin.categories.form.placeholder_nom')"
                    :error="editForm.errors.nom"
                />

                <KcInput
                    id="edition-categorie-ordre"
                    v-model.number="editForm.ordre"
                    name="ordre"
                    type="number"
                    min="0"
                    max="9999"
                    step="1"
                    :label="t('pages.superadmin.categories.form.label_ordre')"
                    :hint="t('pages.superadmin.categories.form.hint_ordre')"
                    :error="editForm.errors.ordre"
                />

                <KcTextarea
                    id="edition-categorie-description"
                    v-model="editForm.description"
                    name="description"
                    class="md:col-span-2"
                    :rows="3"
                    maxlength="1000"
                    :label="t('pages.superadmin.categories.form.label_description')"
                    :placeholder="t('pages.superadmin.categories.form.placeholder_description')"
                    :error="editForm.errors.description"
                />

                <div class="md:col-span-2">
                    <KcSwitch
                        id="edition-categorie-actif"
                        v-model="editForm.actif"
                        :label="t('pages.superadmin.categories.form.label_actif')"
                        :description="t('pages.superadmin.categories.form.hint_actif')"
                    />
                </div>

                <div class="flex items-center gap-3 md:col-span-2">
                    <KcButton type="submit" variant="primary" :loading="editForm.processing" :disabled="editForm.processing">
                        {{ t('pages.superadmin.categories.form.submit_update') }}
                    </KcButton>
                    <KcButton variant="outline" :disabled="editForm.processing" @click="cancelEdition">
                        {{ t('pages.superadmin.categories.action_cancel') }}
                    </KcButton>
                </div>
            </form>
        </KcModal>

        <!-- Confirmation de suppression : l'action est definitive. -->
        <KcModal
            :open="pendingDeletion !== null"
            :title="t('pages.superadmin.categories.delete.title')"
            :description="pendingDeletion
                ? t('pages.superadmin.categories.delete.message', { nom: pendingDeletion.nom })
                : null"
            size="md"
            @close="cancelDeletion"
        >
            <p v-if="deleteError" class="text-sm text-kc-danger">
                {{ deleteError }}
            </p>

            <template #footer>
                <KcButton variant="outline" :disabled="deletingId !== null" @click="cancelDeletion">
                    {{ t('pages.superadmin.categories.action_cancel') }}
                </KcButton>
                <KcButton
                    variant="danger"
                    :loading="deletingId === pendingDeletion?.id"
                    :disabled="deletingId !== null"
                    @click="confirmDeletion"
                >
                    {{ t('pages.superadmin.categories.delete.confirm') }}
                </KcButton>
            </template>
        </KcModal>
    </AuthenticatedLayout>
</template>
