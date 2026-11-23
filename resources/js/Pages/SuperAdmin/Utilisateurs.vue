<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Ban, Check, LayoutDashboard, Search, ShieldCheck, Users } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcInput from '@/Components/KcInput.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcSelect from '@/Components/KcSelect.vue';
import KcStat from '@/Components/KcStat.vue';
import KcTable from '@/Components/KcTable.vue';
import { pushToast } from '@/utils/toaster';

const props = defineProps({
    utilisateurs: Object,
    filters: Object,
    summary: Object,
});

const form = useForm({ ...props.filters });
const page = usePage();
const busyId = ref(null);
const pendingStatus = ref(null);

const ROLE_LABELS = {
    client: 'Client',
    prestataire: 'Prestataire',
    admin: 'Administrateur',
    super_admin: 'Super administrateur',
};

const ROLE_OPTIONS = [
    { value: '', label: 'Tous les rôles' },
    { value: 'client', label: 'Client' },
    { value: 'prestataire', label: 'Prestataire' },
    { value: 'admin', label: 'Administrateur' },
    { value: 'super_admin', label: 'Super administrateur' },
];

const paginationParams = computed(() => ({
    q: form.q ?? '',
    role: form.role ?? '',
}));

function roleLabel(role) {
    return ROLE_LABELS[role] ?? role;
}

function fieldError(field) {
    return form.errors[field] ?? page.props.errors?.[field] ?? null;
}

function search() {
    form.get(route('super-admin.utilisateurs'), { preserveState: true, preserveScroll: true });
}

function setActive(user, actif) {
    busyId.value = user.id;

    router.patch(route('super-admin.utilisateurs.statut', user.id), { actif }, {
        preserveScroll: true,
        onSuccess: () => {
            pendingStatus.value = null;
        },
        onError: () => {
                pushToast('error', "La mise à jour du statut du compte a échoué. Réessayez dans un instant.");
            },
        onFinish: () => {
            busyId.value = null;
        },
    });
}

/**
 * Suspendre ou reactiver un compte est irreversible : une confirmation
 * explicite est demandee avant l'envoi de la requete.
 */
function requestStatusChange(user) {
    pendingStatus.value = { user, actif: !user.actif };
}

function cancelStatusChange() {
    pendingStatus.value = null;
}

function confirmStatusChange() {
    if (!pendingStatus.value) {
        return;
    }

    setActive(pendingStatus.value.user, pendingStatus.value.actif);
}
</script>

<template>
    <Head title="Gestion des utilisateurs" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace super administration"
                title="Gestion des utilisateurs"
                subtitle="Comptes clients, professionnels et administrateurs : recherche, état d'activation et suspension."
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.dashboard')">
                        <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                        Tableau de bord
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Statistiques des comptes">
                    <KcStat label="Comptes au total" :value="props.summary.total" tone="brand">
                        <template #icon>
                            <Users class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="Clients" :value="props.summary.clients" tone="brand">
                        <template #icon>
                            <Users class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="Professionnels" :value="props.summary.professionnels" tone="brand">
                        <template #icon>
                            <Users class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="Comptes suspendus" :value="props.summary.suspendus" tone="danger">
                        <template #icon>
                            <Ban class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </section>

                <form
                    class="grid gap-5 rounded-lg border border-kc-border bg-kc-surface p-6 shadow-sm lg:grid-cols-[minmax(0,1fr)_16rem_auto] lg:items-end"
                    @submit.prevent="search"
                >
                    <KcInput
                        v-model="form.q"
                        id="utilisateurs-recherche"
                        type="search"
                        label="Rechercher un compte"
                        placeholder="Nom, e-mail ou téléphone"
                        :error="fieldError('q')"
                    >
                        <template #icon>
                            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                        </template>
                    </KcInput>

                    <KcSelect
                        v-model="form.role"
                        id="utilisateurs-role"
                        label="Rôle"
                        :options="ROLE_OPTIONS"
                        :error="fieldError('role')"
                    />

                    <KcButton type="submit" variant="primary" size="lg">
                        <Search class="h-4 w-4" aria-hidden="true" />
                        Filtrer
                    </KcButton>
                </form>

                <KcAlert
                    v-if="pendingStatus"
                    :variant="pendingStatus.actif ? 'info' : 'error'"
                    :title="pendingStatus.actif ? 'Confirmer la réactivation ?' : 'Confirmer la suspension ?'"
                >
                    <p>
                        Le compte de {{ pendingStatus.user.prestataire ?? pendingStatus.user.name }}
                        ({{ pendingStatus.user.email }}) sera
                        {{ pendingStatus.actif ? 'réactivé' : 'suspendu' }}.
                    </p>

                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <KcButton
                            :variant="pendingStatus.actif ? 'dark' : 'danger'"
                            size="sm"
                            :loading="busyId === pendingStatus.user.id"
                            :disabled="busyId !== null"
                            @click="confirmStatusChange"
                        >
                            Confirmer l'action ?
                        </KcButton>
                        <KcButton
                            variant="outline"
                            size="sm"
                            :disabled="busyId !== null"
                            @click="cancelStatusChange"
                        >
                            Annuler
                        </KcButton>
                    </div>
                </KcAlert>

                <section aria-label="Liste des comptes">
                    <template v-if="props.utilisateurs.data && props.utilisateurs.data.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable caption="Comptes de la plateforme">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Compte</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Rôle</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Téléphone</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Créé le</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">État</th>
                                        <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Action</th>
                                    </tr>
                                </template>

                                <tr
                                    v-for="user in props.utilisateurs.data"
                                    :key="user.id"
                                    class="align-top transition hover:bg-kc-surface-2"
                                >
                                    <td class="px-4 py-4">
                                        <p class="text-sm font-bold text-kc-text">{{ user.prestataire ?? user.name }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ user.email }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-body">{{ roleLabel(user.role) }}</td>
                                    <td class="px-4 py-4 text-sm text-kc-text-muted">{{ user.phone ?? '—' }}</td>
                                    <td class="px-4 py-4 text-sm text-kc-text-muted">{{ user.inscrit_le }}</td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="user.actif ? 'emerald' : 'rose'" dot>
                                            {{ user.actif ? 'Actif' : 'Suspendu' }}
                                        </KcBadge>
                                    </td>
                                    <td class="px-4 py-4 text-right">
                                        <KcButton
                                            v-if="user.modifiable"
                                            type="button"
                                            size="sm"
                                            :variant="user.actif ? 'danger' : 'dark'"
                                            :disabled="busyId !== null"
                                            @click="requestStatusChange(user)"
                                        >
                                            <Ban v-if="user.actif" class="h-4 w-4" aria-hidden="true" />
                                            <Check v-else class="h-4 w-4" aria-hidden="true" />
                                            {{ user.actif ? 'Suspendre' : 'Réactiver' }}
                                        </KcButton>
                                        <span v-else class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-label text-kc-text-subtle">
                                            <ShieldCheck class="h-4 w-4" aria-hidden="true" />
                                            Protégé
                                        </span>
                                    </td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="space-y-4 md:hidden">
                            <article
                                v-for="user in props.utilisateurs.data"
                                :key="user.id"
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-base font-black text-kc-text">{{ user.prestataire ?? user.name }}</p>
                                        <p class="mt-1 break-all text-xs text-kc-text-subtle">{{ user.email }}</p>
                                    </div>

                                    <KcBadge :variant="user.actif ? 'emerald' : 'rose'" dot>
                                        {{ user.actif ? 'Actif' : 'Suspendu' }}
                                    </KcBadge>
                                </div>

                                <dl class="mt-4 space-y-2 text-sm leading-6">
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Rôle</dt>
                                        <dd class="text-right text-kc-text-body">{{ roleLabel(user.role) }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Téléphone</dt>
                                        <dd class="text-right text-kc-text-muted">{{ user.phone ?? '—' }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Créé le</dt>
                                        <dd class="text-right text-kc-text-muted">{{ user.inscrit_le }}</dd>
                                    </div>
                                </dl>

                                <div class="mt-4">
                                    <KcButton
                                        v-if="user.modifiable"
                                        type="button"
                                        size="sm"
                                        :variant="user.actif ? 'danger' : 'dark'"
                                        :disabled="busyId !== null"
                                        @click="requestStatusChange(user)"
                                    >
                                        <Ban v-if="user.actif" class="h-4 w-4" aria-hidden="true" />
                                        <Check v-else class="h-4 w-4" aria-hidden="true" />
                                        {{ user.actif ? 'Suspendre' : 'Réactiver' }}
                                    </KcButton>
                                    <span v-else class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-label text-kc-text-subtle">
                                        <ShieldCheck class="h-4 w-4" aria-hidden="true" />
                                        Protégé
                                    </span>
                                </div>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        title="Aucun compte trouvé"
                        description="Aucun compte ne correspond aux filtres sélectionnés. Modifiez votre recherche."
                    >
                        <template #icon>
                            <Users class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>

                    <div class="mt-8">
                        <KcPagination
                            :paginator="props.utilisateurs"
                            :params="paginationParams"
                        />
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
