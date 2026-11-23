<script setup>
import { computed, inject, ref } from 'vue';
import KcDrawer from '@/Components/KcDrawer.vue';
import KcLogo from '@/Components/KcLogo.vue';
import KcNotificationBell from '@/Components/KcNotificationBell.vue';
import KcThemeToggle from '@/Components/KcThemeToggle.vue';
import KcToaster from '@/Components/KcToaster.vue';
import KcUserMenu from '@/Components/KcUserMenu.vue';
import KcValidationErrors from '@/Components/KcValidationErrors.vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeftRight,
    Banknote,
    CalendarDays,
    ClipboardList,
    Eye,
    Heart,
    LayoutDashboard,
    Menu,
    MessageCircle,
    Scissors,
    Search,
    Settings,
    Sparkles,
    Star,
    Store,
    Users,
} from 'lucide-vue-next';
import { roleHomeRoute, roleLabel } from '@/utils/role';

const showingNavigationDropdown = ref(false);
const page = usePage();

// ZiggyVue (app.js) fournit la fonction `route` via provide/inject.
// Elle est obligatoire ici : la fonction globale n'existe pas dans le script setup.
const ziggyRoute = inject('route', null);

const user = computed(() => page.props.auth?.user ?? null);
const role = computed(() => user.value?.role ?? 'client');

const clientNavigation = [
    { label: 'Tableau de bord', route: 'client.dashboard', active: ['client.dashboard'], icon: LayoutDashboard },
    { label: 'Rechercher', route: 'client.recherche', active: ['client.recherche', 'client.prestataire.show', 'client.prestataire.reserver'], icon: Search },
    { label: 'Mes réservations', route: 'client.commandes', active: ['client.commandes'], icon: CalendarDays },
    { label: 'Mes paiements', route: 'client.paiements', active: ['client.paiements'], icon: Banknote },
    { label: 'Mes avis', route: 'client.avis', active: ['client.avis'], icon: Star },
    { label: 'Mes favoris', route: 'client.favoris', active: ['client.favoris'], icon: Heart },
    { label: 'Messagerie', route: 'client.messagerie', active: ['client.messagerie', 'client.messagerie.show'], icon: MessageCircle },
];

const prestataireNavigation = [
    { label: 'Tableau de bord', route: 'prestataire.dashboard', active: ['prestataire.dashboard'], icon: LayoutDashboard },
    { label: 'Fiche du salon', route: 'prestataire.profil.edit', active: ['prestataire.profil.edit'], icon: Store },
    { label: 'Aperçu public', route: 'prestataire.profil.apercu', active: ['prestataire.profil.apercu'], icon: Eye },
    { label: 'Planning', route: 'prestataire.planning', active: ['prestataire.planning'], icon: CalendarDays },
    { label: 'Mes services', route: 'prestataire.services', active: ['prestataire.services'], icon: Scissors },
    { label: 'Employés', route: 'prestataire.employes', active: ['prestataire.employes'], icon: Users },
    { label: 'Réservations', route: 'prestataire.commandes', active: ['prestataire.commandes'], icon: ClipboardList },
    { label: 'Messagerie', route: 'prestataire.messagerie', active: ['prestataire.messagerie', 'prestataire.messagerie.show'], icon: MessageCircle },
    { label: 'Paiements', route: 'prestataire.paiements', active: ['prestataire.paiements'], icon: Banknote },
    { label: 'Abonnement', route: 'prestataire.abonnements', active: ['prestataire.abonnements'], icon: Sparkles },
];

const employeNavigation = [
    { label: 'Mon agenda', route: 'employe.dashboard', active: ['employe.dashboard'], icon: LayoutDashboard },
    { label: 'Mes réservations', route: 'employe.commandes', active: ['employe.commandes'], icon: ClipboardList },
];

const adminNavigation = [
    { label: 'Tableau de bord', route: 'admin.dashboard', active: ['admin.dashboard'], icon: LayoutDashboard },
    { label: 'Prestataires', route: 'admin.prestataires', active: ['admin.prestataires'], icon: Store },
    { label: 'Commandes', route: 'admin.commandes', active: ['admin.commandes'], icon: ClipboardList },
];

const superAdminNavigation = [
    { label: 'Tableau de bord', route: 'super-admin.dashboard', active: ['super-admin.dashboard'], icon: LayoutDashboard },
    { label: 'Professionnels', route: 'super-admin.professionnels.index', active: ['super-admin.professionnels.index', 'super-admin.professionnels.show'], icon: Store },
    { label: 'Paiements', route: 'super-admin.paiements', active: ['super-admin.paiements'], icon: Banknote },
    { label: 'Reversements', route: 'super-admin.reversements', active: ['super-admin.reversements'], icon: ArrowLeftRight },
    { label: 'Réglages', route: 'super-admin.reglages', active: ['super-admin.reglages'], icon: Settings },
    { label: 'Utilisateurs', route: 'super-admin.utilisateurs', active: ['super-admin.utilisateurs'], icon: Users },
    { label: 'Abonnements', route: 'super-admin.abonnements', active: ['super-admin.abonnements'], icon: Sparkles },
];

const navigation = computed(() => {
    switch (role.value) {
        case 'prestataire':
            return prestataireNavigation;
        case 'employe':
            return employeNavigation;
        case 'admin':
            return adminNavigation;
        case 'super_admin':
            return superAdminNavigation;
        default:
            return clientNavigation;
    }
});

const homeRoute = computed(() => roleHomeRoute(role.value));
const spaceLabel = computed(() => roleLabel(role.value));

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
    <div class="min-h-screen bg-kc-cream text-kc-text">
        <!-- Barre supérieure : navigation, notifications et profil -->
        <header class="sticky top-0 z-40 border-b border-kc-border bg-kc-surface/95 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-[1600px] items-center gap-3 px-4 sm:px-6 lg:px-8">
                <KcLogo
                    :href="route(homeRoute)"
                    size="sm"
                    :subtitle="spaceLabel"
                    class="shrink-0"
                />

                <nav
                    class="hidden min-w-0 flex-1 items-center gap-0.5 xl:flex"
                    aria-label="Navigation principale"
                >
                    <Link
                        v-for="item in navigation"
                        :key="item.route"
                        :href="route(item.route)"
                        class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-sm font-semibold transition focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30"
                        :class="isNavigationActive(item) ? 'bg-kc-accent-soft text-kc-accent-strong' : 'text-kc-text-muted hover:bg-kc-surface-3 hover:text-kc-text'"
                        :aria-current="isNavigationActive(item) ? 'page' : undefined"
                    >
                        <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span class="whitespace-nowrap">{{ item.label }}</span>
                    </Link>
                </nav>

                <div class="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-2">
                    <button
                        type="button"
                        class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-kc-border-strong bg-kc-surface px-3 text-sm font-bold text-kc-text-body transition hover:bg-kc-surface-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30 xl:hidden"
                        :aria-expanded="showingNavigationDropdown"
                        aria-controls="navigation-mobile"
                        @click="showingNavigationDropdown = true"
                    >
                        <Menu class="h-4 w-4" aria-hidden="true" />
                        <span class="hidden sm:inline">Menu</span>
                        <span class="sr-only sm:hidden">Ouvrir la navigation</span>
                    </button>

                    <KcNotificationBell />

                    <KcThemeToggle />

                    <KcUserMenu :user="user" :role="role" />
                </div>
            </div>
        </header>

        <!-- Navigation mobile (panneau lateral) -->
        <KcDrawer
            :open="showingNavigationDropdown"
            title="Navigation"
            side="left"
            hide-from="xl"
            @close="showingNavigationDropdown = false"
        >
            <nav id="navigation-mobile" class="space-y-1" aria-label="Navigation principale mobile">
                <Link
                    v-for="item in navigation"
                    :key="item.route"
                    :href="route(item.route)"
                    class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium transition focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30"
                    :class="isNavigationActive(item) ? 'bg-kc-accent-soft text-kc-accent-strong' : 'text-kc-text-body hover:bg-kc-surface-2'"
                    :aria-current="isNavigationActive(item) ? 'page' : undefined"
                    @click="showingNavigationDropdown = false"
                >
                    <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span>{{ item.label }}</span>
                </Link>
            </nav>
        </KcDrawer>

        <!-- En-tête de page -->
        <header v-if="$slots.header" class="border-b border-kc-border bg-kc-surface">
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

        <KcToaster />
    </div>
</template>
