<script setup>
import { computed, inject, ref } from 'vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcDrawer from '@/Components/KcDrawer.vue';
import KcLogo from '@/Components/KcLogo.vue';
import KcToaster from '@/Components/KcToaster.vue';
import KcValidationErrors from '@/Components/KcValidationErrors.vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Banknote,
    Bell,
    CalendarDays,
    ClipboardList,
    Eye,
    LayoutDashboard,
    LogOut,
    Menu,
    MessageCircle,
    Scissors,
    Search,
    Sparkles,
    Star,
    Store,
    UserRound,
    Users,
} from 'lucide-vue-next';

const showingNavigationDropdown = ref(false);
const page = usePage();

// ZiggyVue (app.js) fournit la fonction `route` via provide/inject.
// Elle est obligatoire ici : la fonction globale n'existe pas dans le script setup.
const ziggyRoute = inject('route', null);

const user = computed(() => page.props.auth?.user ?? null);
const role = computed(() => user.value?.role ?? 'client');

const roleLabels = {
    client: 'Espace client',
    prestataire: 'Espace professionnel',
    admin: 'Espace administration',
    super_admin: 'Espace super administration',
};

const roleBadges = {
    client: { label: 'Client', variant: 'rose' },
    prestataire: { label: 'Professionnel', variant: 'amber' },
    admin: { label: 'Administrateur', variant: 'stone' },
    super_admin: { label: 'Super administrateur', variant: 'dark' },
};

const clientNavigation = [
    { label: 'Tableau de bord', route: 'client.dashboard', active: ['client.dashboard'], icon: LayoutDashboard },
    { label: 'Rechercher un professionnel', route: 'client.recherche', active: ['client.recherche', 'client.prestataire.show', 'client.prestataire.reserver'], icon: Search },
    { label: 'Mes réservations', route: 'client.commandes', active: ['client.commandes'], icon: CalendarDays },
    { label: 'Mes paiements', route: 'client.paiements', active: ['client.paiements'], icon: Banknote },
    { label: 'Mes avis', route: 'client.avis', active: ['client.avis'], icon: Star },
    { label: 'Notifications', route: 'client.notifications', active: ['client.notifications'], icon: Bell },
    { label: 'Messagerie', route: 'client.messagerie', active: ['client.messagerie', 'client.messagerie.show'], icon: MessageCircle },
];

const prestataireNavigation = [
    { label: 'Tableau de bord', route: 'prestataire.dashboard', active: ['prestataire.dashboard'], icon: LayoutDashboard },
    { label: 'Fiche du salon', route: 'prestataire.profil.edit', active: ['prestataire.profil.edit'], icon: Store },
    { label: 'Aperçu public', route: 'prestataire.profil.apercu', active: ['prestataire.profil.apercu'], icon: Eye },
    { label: 'Planning', route: 'prestataire.planning', active: ['prestataire.planning'], icon: CalendarDays },
    { label: 'Mes services', route: 'prestataire.services', active: ['prestataire.services'], icon: Scissors },
    { label: 'Réservations', route: 'prestataire.commandes', active: ['prestataire.commandes'], icon: ClipboardList },
    { label: 'Messagerie', route: 'prestataire.messagerie', active: ['prestataire.messagerie', 'prestataire.messagerie.show'], icon: MessageCircle },
    { label: 'Paiements', route: 'prestataire.paiements', active: ['prestataire.paiements'], icon: Banknote },
    { label: 'Abonnement', route: 'prestataire.abonnements', active: ['prestataire.abonnements'], icon: Sparkles },
];

const adminNavigation = [
    { label: 'Tableau de bord', route: 'admin.dashboard', active: ['admin.dashboard'], icon: LayoutDashboard },
    { label: 'Prestataires', route: 'admin.prestataires', active: ['admin.prestataires'], icon: Store },
    { label: 'Commandes', route: 'admin.commandes', active: ['admin.commandes'], icon: ClipboardList },
];

const superAdminNavigation = [
    { label: 'Tableau de bord', route: 'super-admin.dashboard', active: ['super-admin.dashboard'], icon: LayoutDashboard },
    { label: 'Utilisateurs', route: 'super-admin.utilisateurs', active: ['super-admin.utilisateurs'], icon: Users },
    { label: 'Abonnements', route: 'super-admin.abonnements', active: ['super-admin.abonnements'], icon: Sparkles },
];

const navigation = computed(() => {
    switch (role.value) {
        case 'prestataire':
            return prestataireNavigation;
        case 'admin':
            return adminNavigation;
        case 'super_admin':
            return superAdminNavigation;
        default:
            return clientNavigation;
    }
});

const homeRoute = computed(() => {
    switch (role.value) {
        case 'prestataire':
            return 'prestataire.dashboard';
        case 'admin':
            return 'admin.dashboard';
        case 'super_admin':
            return 'super-admin.dashboard';
        default:
            return 'client.dashboard';
    }
});

const currentBadge = computed(() => roleBadges[role.value] ?? roleBadges.client);

const userInitial = computed(() => {
    const name = (user.value?.name ?? '').trim();
    return name ? name.charAt(0).toUpperCase() : 'K';
});

function isNavigationActive(item) {
    if (typeof ziggyRoute !== 'function') {
        return false;
    }

    const router = ziggyRoute();

    if (!router || typeof router.current !== 'function') {
        return false;
    }

    return item.active.some((pattern) => router.current(pattern));
}
</script>

<template>
    <div class="min-h-screen bg-kc-cream text-stone-900">
        <div class="lg:flex">
            <!-- Barre latérale (bureau) -->
            <aside class="hidden w-72 shrink-0 flex-col border-r border-stone-200 bg-white lg:flex">
                <div class="border-b border-stone-200 px-6 py-6">
                    <KcLogo :href="route(homeRoute)" :subtitle="roleLabels[role] ?? roleLabels.client" />
                </div>

                <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5" aria-label="Navigation principale">
                    <Link
                        v-for="item in navigation"
                        :key="item.route"
                        :href="route(item.route)"
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30"
                        :class="isNavigationActive(item) ? 'bg-rose-50 text-rose-800' : 'text-stone-600 hover:bg-stone-50 hover:text-stone-900'"
                        :aria-current="isNavigationActive(item) ? 'page' : undefined"
                    >
                        <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>{{ item.label }}</span>
                    </Link>
                </nav>

                <div class="border-t border-stone-200 p-4">
                    <div class="flex items-center gap-3 px-2">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-amber-400 via-rose-400 to-fuchsia-500 text-sm font-black text-white" aria-hidden="true">
                            {{ userInitial }}
                        </span>
                        <span class="block min-w-0 flex-1">
                            <span class="block truncate text-sm font-bold text-stone-900">{{ user?.name }}</span>
                            <span class="mt-1 block truncate text-xs text-stone-500">{{ user?.email }}</span>
                        </span>
                    </div>

                    <div class="mt-3 px-2">
                        <KcBadge :variant="currentBadge.variant" dot>{{ currentBadge.label }}</KcBadge>
                    </div>

                    <Link :href="route('profile.edit')" class="mt-3 block rounded-lg px-2 py-2 text-sm font-medium text-stone-600 transition hover:bg-stone-50 hover:text-stone-900 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30">
                        Mon profil
                    </Link>
                    <Link :href="route('logout')" method="post" as="button" class="mt-1 block w-full rounded-lg px-2 py-2 text-left text-sm font-medium text-stone-600 transition hover:bg-stone-50 hover:text-rose-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30">
                        Déconnexion
                    </Link>
                </div>
            </aside>

            <div class="min-w-0 flex-1">
                <!-- En-tête mobile -->
                <div class="sticky top-0 z-30 border-b border-stone-200 bg-white lg:hidden">
                    <div class="flex h-16 items-center justify-between gap-3 px-4">
                        <KcLogo :href="route(homeRoute)" size="sm" :subtitle="roleLabels[role] ?? roleLabels.client" />
                        <button
                            type="button"
                            class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-stone-300 bg-white px-4 text-sm font-bold text-stone-700 transition hover:bg-stone-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30"
                            :aria-expanded="showingNavigationDropdown"
                            aria-controls="navigation-mobile"
                            @click="showingNavigationDropdown = true"
                        >
                            <Menu class="h-4 w-4" aria-hidden="true" />
                            Menu
                        </button>
                    </div>
                </div>

                <!-- Navigation mobile (panneau lateral) -->
                <KcDrawer
                    :open="showingNavigationDropdown"
                    title="Navigation"
                    side="left"
                    @close="showingNavigationDropdown = false"
                >
                    <nav id="navigation-mobile" class="space-y-1" aria-label="Navigation principale mobile">
                        <Link
                            v-for="item in navigation"
                            :key="item.route"
                            :href="route(item.route)"
                            class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium transition focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30"
                            :class="isNavigationActive(item) ? 'bg-rose-50 text-rose-800' : 'text-stone-700 hover:bg-stone-50'"
                            :aria-current="isNavigationActive(item) ? 'page' : undefined"
                            @click="showingNavigationDropdown = false"
                        >
                            <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>{{ item.label }}</span>
                        </Link>
                    </nav>

                    <div class="mt-5 space-y-1 border-t border-stone-200 pt-5">
                        <div class="flex items-center gap-3 px-3 pb-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-amber-400 via-rose-400 to-fuchsia-500 text-sm font-black text-white" aria-hidden="true">
                                {{ userInitial }}
                            </span>
                            <span class="block min-w-0 flex-1">
                                <span class="block truncate text-sm font-bold text-stone-900">{{ user?.name }}</span>
                                <span class="mt-1 block truncate text-xs text-stone-500">{{ user?.email }}</span>
                            </span>
                        </div>

                        <div class="px-3 pb-3">
                            <KcBadge :variant="currentBadge.variant" dot>{{ currentBadge.label }}</KcBadge>
                        </div>

                        <Link :href="route('profile.edit')" class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium text-stone-700 transition hover:bg-stone-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30" @click="showingNavigationDropdown = false">
                            <UserRound class="h-4 w-4 shrink-0" aria-hidden="true" />
                            Mon profil
                        </Link>
                        <Link :href="route('logout')" method="post" as="button" class="flex w-full items-center gap-3 rounded-lg px-3 py-3 text-left text-sm font-medium text-stone-700 transition hover:bg-rose-50 hover:text-rose-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30" @click="showingNavigationDropdown = false">
                            <LogOut class="h-4 w-4 shrink-0" aria-hidden="true" />
                            Déconnexion
                        </Link>
                    </div>
                </KcDrawer>

                <!-- En-tête de page -->
                <header v-if="$slots.header" class="border-b border-stone-200 bg-white">
                    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        <slot name="header" />
                    </div>
                </header>

                <!-- Contenu -->
                <main>
                    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                        <KcValidationErrors />
                    </div>
                    <slot />
                </main>
            </div>
        </div>

        <KcToaster />
    </div>
</template>
