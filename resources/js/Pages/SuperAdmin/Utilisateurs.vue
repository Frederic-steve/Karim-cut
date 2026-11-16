<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Ban, Check, Search } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps({
    utilisateurs: Object,
    filters: Object,
    summary: Object,
});

const form = useForm({ ...props.filters });
const page = usePage();
const busyId = ref(null);

function search() {
    form.get(route('super-admin.utilisateurs'), { preserveState: true, preserveScroll: true });
}

function setActive(user, actif) {
    busyId.value = user.id;
    router.patch(route('super-admin.utilisateurs.statut', user.id), { actif }, {
        preserveScroll: true,
        onFinish: () => { busyId.value = null; },
    });
}

function visitPage(url) {
    if (url) router.visit(url, { preserveScroll: true });
}
</script>

<template>
    <Head title="Gestion des utilisateurs" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Gestion des utilisateurs</h2>
                <Link :href="route('super-admin.dashboard')" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700 hover:border-rose-300 hover:text-rose-800">Tableau de bord</Link>
            </div>
        </template>

        <div class="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
            <p v-if="page.props.flash?.success" role="status" class="border-l-2 border-emerald-600 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ page.props.flash.success }}</p>

            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Statistiques des comptes">
                <div class="border border-stone-200 bg-white p-5"><p class="text-sm text-stone-500">Comptes au total</p><p class="mt-2 text-2xl font-bold text-stone-900">{{ props.summary.total }}</p></div>
                <div class="border border-stone-200 bg-white p-5"><p class="text-sm text-stone-500">Clients</p><p class="mt-2 text-2xl font-bold text-stone-900">{{ props.summary.clients }}</p></div>
                <div class="border border-stone-200 bg-white p-5"><p class="text-sm text-stone-500">Professionnels</p><p class="mt-2 text-2xl font-bold text-stone-900">{{ props.summary.professionnels }}</p></div>
                <div class="border border-rose-200 bg-rose-50 p-5"><p class="text-sm text-rose-800">Comptes suspendus</p><p class="mt-2 text-2xl font-bold text-rose-900">{{ props.summary.suspendus }}</p></div>
            </section>

            <form class="grid gap-3 border-y border-stone-200 bg-white p-4 sm:grid-cols-[minmax(15rem,1fr)_12rem_auto]" @submit.prevent="search">
                <label class="relative block">
                    <span class="sr-only">Rechercher un compte</span>
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" aria-hidden="true" />
                    <input v-model="form.q" type="search" placeholder="Nom, e-mail ou téléphone" class="block w-full rounded-lg border-stone-300 py-2.5 pl-9 text-sm focus:border-rose-500 focus:ring-rose-500" />
                </label>
                <label>
                    <span class="sr-only">Filtrer par rôle</span>
                    <select v-model="form.role" class="block w-full rounded-lg border-stone-300 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500">
                        <option value="">Tous les rôles</option>
                        <option value="client">Client</option>
                        <option value="prestataire">Prestataire</option>
                        <option value="admin">Admin</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </label>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-stone-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-stone-700"><Search class="h-4 w-4" aria-hidden="true" />Filtrer</button>
            </form>

            <section class="overflow-x-auto border-y border-stone-200 bg-white">
                <table class="w-full min-w-[820px] text-left text-sm">
                    <thead class="border-b border-stone-200 bg-stone-50 text-xs uppercase text-stone-500">
                        <tr><th class="px-4 py-3 font-semibold">Compte</th><th class="px-4 py-3 font-semibold">Rôle</th><th class="px-4 py-3 font-semibold">Téléphone</th><th class="px-4 py-3 font-semibold">Créé le</th><th class="px-4 py-3 font-semibold">État</th><th class="px-4 py-3 font-semibold">Action</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="user in props.utilisateurs.data" :key="user.id">
                            <td class="px-4 py-4"><p class="font-semibold text-stone-900">{{ user.prestataire || user.name }}</p><p class="mt-1 text-xs text-stone-500">{{ user.email }}</p></td>
                            <td class="px-4 py-4 capitalize text-stone-700">{{ user.role.replace('_', ' ') }}</td>
                            <td class="px-4 py-4 text-stone-600">{{ user.phone || '—' }}</td>
                            <td class="px-4 py-4 text-stone-600">{{ user.inscrit_le }}</td>
                            <td class="px-4 py-4"><span class="rounded-full px-2 py-1 text-xs font-semibold" :class="user.actif ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-800'">{{ user.actif ? 'Actif' : 'Suspendu' }}</span></td>
                            <td class="px-4 py-4">
                                <button v-if="user.modifiable" type="button" :disabled="busyId === user.id" class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition disabled:opacity-50" :class="user.actif ? 'border-rose-200 text-rose-800 hover:bg-rose-50' : 'border-emerald-200 text-emerald-800 hover:bg-emerald-50'" @click="setActive(user, !user.actif)">
                                    <Ban v-if="user.actif" class="h-4 w-4" aria-hidden="true" />
                                    <Check v-else class="h-4 w-4" aria-hidden="true" />
                                    {{ user.actif ? 'Suspendre' : 'Réactiver' }}
                                </button>
                                <span v-else class="text-xs text-stone-400">Protégé</span>
                            </td>
                        </tr>
                        <tr v-if="!props.utilisateurs.data.length"><td colspan="6" class="px-4 py-12 text-center text-stone-500">Aucun compte ne correspond aux filtres.</td></tr>
                    </tbody>
                </table>
            </section>

            <nav v-if="props.utilisateurs.links.length > 3" class="flex flex-wrap justify-center gap-2" aria-label="Pagination utilisateurs">
                <button v-for="link in props.utilisateurs.links" :key="link.label" type="button" :disabled="!link.url" class="border px-3 py-2 text-sm disabled:opacity-40" :class="link.active ? 'border-stone-900 bg-stone-900 text-white' : 'border-stone-300 text-stone-700'" @click="visitPage(link.url)" v-html="link.label" />
            </nav>
        </div>
    </AuthenticatedLayout>
</template>
