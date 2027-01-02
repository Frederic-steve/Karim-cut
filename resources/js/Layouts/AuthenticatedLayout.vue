<script setup>
import { computed, inject, onMounted, ref } from 'vue';
import KcBottomNav from '@/Components/KcBottomNav.vue';
import KcBreadcrumb from '@/Components/KcBreadcrumb.vue';
import KcDrawer from '@/Components/KcDrawer.vue';
import KcGlobalSearch from '@/Components/KcGlobalSearch.vue';
import KcLanguageSelector from '@/Components/KcLanguageSelector.vue';
import KcLogo from '@/Components/KcLogo.vue';
import KcNavList from '@/Components/KcNavList.vue';
import KcNotificationBell from '@/Components/KcNotificationBell.vue';
import KcSidebar from '@/Components/KcSidebar.vue';
import KcThemeToggle from '@/Components/KcThemeToggle.vue';
import KcToaster from '@/Components/KcToaster.vue';
import KcAppelAudio from '@/Components/Messagerie/KcAppelAudio.vue';
import KcUserMenu from '@/Components/KcUserMenu.vue';
import KcValidationErrors from '@/Components/KcValidationErrors.vue';
import { usePage } from '@inertiajs/vue3';
import { t } from '@/utils/i18n';
import { isNavItemActive, navigationFor } from '@/utils/navigation';
import { roleHomeRoute, roleLabel } from '@/utils/role';

const showingNavigationDrawer = ref(false);
const sidebarCollapsed = ref(false);
const page = usePage();

// ZiggyVue (app.js) fournit la fonction `route` via provide/inject.
const ziggyRoute = inject('route', null);

const user = computed(() => page.props.auth?.user ?? null);
const role = computed(() => user.value?.role ?? 'client');

const navigation = computed(() => navigationFor(role.value));

const homeRoute = computed(() => roleHomeRoute(role.value));
const spaceLabel = computed(() => roleLabel(role.value));

/** Pages communes a tous les roles, absentes du menu lateral. */
const SHARED_PAGES = {
    'notifications.index': 'notifications.label',
    'profile.edit': 'user_menu.my_profile',
};

/**
 * Libelle de la page courante, deduit de l'element de navigation actif :
 * il vient de la meme source que le menu et suit donc la langue active.
 */
const currentLabel = computed(() => {
    const active = navigation.value.find((item) => isNavItemActive(item, ziggyRoute));

    if (active) {
        return t(active.label);
    }

    const name = typeof ziggyRoute === 'function' ? ziggyRoute().current() : null;

    return SHARED_PAGES[name] ? t(SHARED_PAGES[name]) : null;
});

const breadcrumb = computed(() => [
    { label: spaceLabel.value, href: route(homeRoute.value) },
    ...(currentLabel.value ? [{ label: currentLabel.value }] : []),
]);

/**
 * Version reduite de la barre laterale : memorisee dans le navigateur, elle
 * survit aux rechargements et aux navigations Inertia.
 */
const SIDEBAR_STORAGE_KEY = 'kc-sidebar-collapsed';

onMounted(() => {
    try {
        sidebarCollapsed.value = window.localStorage.getItem(SIDEBAR_STORAGE_KEY) === '1';
    } catch {
        sidebarCollapsed.value = false;
    }
});

function updateSidebarCollapsed(value) {
    sidebarCollapsed.value = value;

    try {
        window.localStorage.setItem(SIDEBAR_STORAGE_KEY, value ? '1' : '0');
    } catch {
        // Stockage indisponible : l'etat reste valable pour la session.
    }
}
</script>

<template>
    <div class="min-h-screen bg-kc-cream text-kc-text">
        <a href="#contenu" class="kc-skip-link">{{ t('app.skip_to_content') }}</a>

        <!-- Barre laterale (bureau) -->
        <aside class="fixed inset-y-0 left-0 z-40 hidden lg:block" :class="sidebarCollapsed ? 'w-[4.5rem]' : 'w-64'">
            <KcSidebar
                :items="navigation"
                :space-label="spaceLabel"
                :home-href="route(homeRoute)"
                :collapsed="sidebarCollapsed"
                @update:collapsed="updateSidebarCollapsed"
            />
        </aside>

        <div class="flex min-h-screen flex-col" :class="sidebarCollapsed ? 'lg:pl-[4.5rem]' : 'lg:pl-64'">
            <!-- Barre superieure -->
            <header class="sticky top-0 z-30 border-b border-kc-border bg-kc-cream">
                <div class="mx-auto flex h-16 max-w-7xl items-center gap-2 px-4 sm:px-6 lg:px-8">
                    <KcLogo :href="route(homeRoute)" size="sm" compact class="lg:hidden" />

                    <KcBreadcrumb :items="breadcrumb" class="hidden flex-1 sm:block" />
                    <span class="flex-1 sm:hidden" />

                    <KcGlobalSearch class="mr-1" />

                    <div class="flex shrink-0 items-center">
                        <KcLanguageSelector />
                        <KcThemeToggle />
                        <KcNotificationBell />
                        <KcUserMenu :user="user" :role="role" />
                    </div>
                </div>
            </header>

            <main id="contenu" tabindex="-1" class="mx-auto w-full max-w-7xl flex-1 px-4 pb-28 pt-6 outline-none sm:px-6 lg:px-8 lg:pb-16 lg:pt-8">
                <div v-if="$slots.header" class="mb-6 lg:mb-8">
                    <slot name="header" />
                    <div class="kc-comb mt-5 text-kc-border-strong" aria-hidden="true" />
                </div>

                <KcValidationErrors />
                <slot />
            </main>
        </div>

        <KcBottomNav :items="navigation" :menu-open="showingNavigationDrawer" @menu="showingNavigationDrawer = true" />

        <KcDrawer
            :open="showingNavigationDrawer"
            :title="spaceLabel"
            side="left"
            hide-from="lg"
            @close="showingNavigationDrawer = false"
        >
            <nav id="navigation-mobile" :aria-label="t('nav.main_mobile')">
                <KcNavList :items="navigation" @navigate="showingNavigationDrawer = false" />
            </nav>
        </KcDrawer>

        <KcToaster />
        <!-- Appels audio : un appel entrant s'affiche sur toutes les pages. -->
        <KcAppelAudio />
    </div>
</template>
