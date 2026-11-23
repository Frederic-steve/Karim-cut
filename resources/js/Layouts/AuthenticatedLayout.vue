<script setup>
import { computed, inject, onMounted, ref } from 'vue';
import KcDrawer from '@/Components/KcDrawer.vue';
import KcGlobalSearch from '@/Components/KcGlobalSearch.vue';
import KcLanguageSelector from '@/Components/KcLanguageSelector.vue';
import KcLogo from '@/Components/KcLogo.vue';
import KcNotificationBell from '@/Components/KcNotificationBell.vue';
import KcSidebar from '@/Components/KcSidebar.vue';
import KcThemeToggle from '@/Components/KcThemeToggle.vue';
import KcToaster from '@/Components/KcToaster.vue';
import KcUserMenu from '@/Components/KcUserMenu.vue';
import KcValidationErrors from '@/Components/KcValidationErrors.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu } from 'lucide-vue-next';
import { t } from '@/utils/i18n';
import { navigationFor } from '@/utils/navigation';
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

/**
 * Libelle de la page courante, deduit de l'element de navigation actif.
 *
 * Aucune information n'est inventee : le titre vient de la meme source que
 * le menu, donc il suit la langue active.
 */
const currentLabel = computed(() => {
    const active = navigation.value.find((item) => isActive(item));

    return active ? t(active.label) : spaceLabel.value;
});

/**
 * L'element de navigation est actif si l'URL courante correspond a l'une
 * des routes declarees dans `active` (la route elle-meme ou ses enfants).
 */
function isActive(item) {
    if (typeof ziggyRoute !== 'function') {
        return false;
    }

    const router = ziggyRoute();

    if (! router || typeof router.current !== 'function') {
        return false;
    }

    return item.active.some((pattern) => router.current(pattern));
}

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
        <!-- Barre laterale (bureau) -->
        <aside
            class="fixed inset-y-0 left-0 z-40 hidden transition-[width] duration-base ease-out lg:block"
            :class="sidebarCollapsed ? 'w-20' : 'w-64'"
        >
            <KcSidebar
                :items="navigation"
                :space-label="spaceLabel"
                :collapsed="sidebarCollapsed"
                @update:collapsed="updateSidebarCollapsed"
            />
        </aside>

        <!-- Enveloppe principale : decalee pour laisser la place a la barre -->
        <div
            class="flex min-h-screen flex-col transition-[padding] duration-base ease-out"
            :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-64'"
        >
            <!-- Barre superieure -->
            <header class="sticky top-0 z-30 border-b border-kc-border bg-kc-surface/95 backdrop-blur-sm">
                <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                    <button
                        type="button"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-kc-border-strong bg-kc-surface text-kc-text-body transition hover:bg-kc-surface-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30 lg:hidden"
                        :aria-expanded="showingNavigationDrawer"
                        aria-controls="navigation-mobile"
                        :aria-label="t('nav.open_menu')"
                        @click="showingNavigationDrawer = true"
                    >
                        <Menu class="h-4 w-4" aria-hidden="true" />
                    </button>

                    <KcLogo
                        :href="route(homeRoute)"
                        size="sm"
                        class="shrink-0 lg:hidden"
                    />

                    <div class="min-w-0 flex-1">
                        <h1 class="truncate text-sm font-black text-kc-text sm:text-base">
                            {{ currentLabel }}
                        </h1>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <KcGlobalSearch class="hidden md:block" />

                        <KcNotificationBell />

                        <KcLanguageSelector />

                        <KcThemeToggle />

                        <KcUserMenu :user="user" :role="role" />
                    </div>
                </div>
            </header>

            <!-- Navigation mobile (panneau lateral) -->
            <KcDrawer
                :open="showingNavigationDrawer"
                :title="t('drawer.navigation')"
                side="left"
                hide-from="lg"
                @close="showingNavigationDrawer = false"
            >
                <nav id="navigation-mobile" :aria-label="t('nav.main_mobile')">
                    <ul class="space-y-1">
                        <li v-for="item in navigation" :key="item.key">
                            <Link
                                :href="route(item.route)"
                                class="group relative flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-semibold transition focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
                                :class="isActive(item)
                                    ? 'bg-kc-accent-soft text-kc-accent-strong'
                                    : 'text-kc-text-body hover:bg-kc-surface-2'"
                                :aria-current="isActive(item) ? 'page' : undefined"
                                @click="showingNavigationDrawer = false"
                            >
                                <span
                                    v-if="isActive(item)"
                                    class="absolute inset-y-1.5 left-0 w-1 rounded-full bg-kc-accent"
                                    aria-hidden="true"
                                />

                                <component
                                    :is="item.icon"
                                    class="h-4 w-4 shrink-0"
                                    :class="isActive(item) ? 'text-kc-accent' : 'text-kc-text-faint'"
                                    aria-hidden="true"
                                />

                                <span class="truncate">{{ t(item.label) }}</span>
                            </Link>
                        </li>
                    </ul>
                </nav>
            </KcDrawer>

            <!-- En-tete de page -->
            <header v-if="$slots.header" class="border-b border-kc-border bg-kc-surface">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Contenu -->
            <main class="flex-1">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <KcValidationErrors />
                </div>
                <slot />
            </main>
        </div>

        <KcToaster />
    </div>
</template>
