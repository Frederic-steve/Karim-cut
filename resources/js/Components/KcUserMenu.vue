<script setup>
import KcBadge from '@/Components/KcBadge.vue';
import { Link } from '@inertiajs/vue3';
import { computed, inject, onBeforeUnmount, onMounted, ref } from 'vue';
import { ChevronDown, LayoutDashboard, LogOut, UserRound } from 'lucide-vue-next';
import { roleBadge, roleHomeRoute } from '@/utils/role';
import { t } from '@/utils/i18n';

/**
 * Menu profil (coin supérieur droit).
 *
 * Regroupe l'identité, le badge de rôle, les liens de navigation personnelle et
 * la déconnexion. Se ferme au clic extérieur, à la touche Échap et après
 * activation d'un lien.
 */
const props = defineProps({
    user: {
        type: Object,
        default: null,
    },
    role: {
        type: String,
        default: 'client',
    },
});

// ZiggyVue fournit la fonction `route` via provide/inject.
const ziggyRoute = inject('route', null);

const open = ref(false);
const root = ref(null);
const trigger = ref(null);

const badge = computed(() => roleBadge(props.role));
const homeRoute = computed(() => roleHomeRoute(props.role));

const initial = computed(() => {
    const name = (props.user?.name ?? '').trim();

    return name ? name.charAt(0).toUpperCase() : 'K';
});

function path(name, params) {
    if (typeof ziggyRoute === 'function') {
        return ziggyRoute(name, params);
    }

    return '';
}

function toggle() {
    open.value = !open.value;
}

function close() {
    open.value = false;
}

function onDocumentClick(event) {
    if (root.value && !root.value.contains(event.target)) {
        close();
    }
}

function onKeydown(event) {
    if (event.key === 'Escape' && open.value) {
        close();
        trigger.value?.focus();
    }
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="root" class="relative">
        <button
            ref="trigger"
            type="button"
            class="flex items-center gap-2 rounded-full border border-kc-border bg-kc-surface py-1 pl-1 pr-2 transition hover:border-kc-border-strong hover:bg-kc-surface-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
            :aria-expanded="open"
            aria-haspopup="true"
            :aria-label="t('user_menu.aria_label', { name: user?.name ?? 'utilisateur' })"
            @click="toggle"
        >
            <span
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-amber-300 to-kc-accent text-xs font-black text-kc-accent-contrast"
                aria-hidden="true"
            >
                {{ initial }}
            </span>

            <span class="hidden max-w-[10rem] truncate text-sm font-bold text-kc-text-strong sm:block">
                {{ user?.name }}
            </span>

            <ChevronDown
                class="hidden h-4 w-4 shrink-0 text-kc-text-subtle transition sm:block"
                :class="open ? 'rotate-180' : ''"
                aria-hidden="true"
            />
        </button>

        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="translate-y-1 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="translate-y-0 opacity-100"
            leave-to-class="translate-y-1 opacity-0"
        >
            <div
                v-if="open"
                class="absolute right-0 z-dropdown mt-2 w-72 overflow-hidden rounded-xl border border-kc-border bg-kc-surface shadow-floating"
            >
                <div class="flex items-start gap-3 border-b border-kc-border bg-kc-surface-2 px-4 py-4">
                    <span
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-amber-300 to-kc-accent text-sm font-black text-kc-accent-contrast"
                        aria-hidden="true"
                    >
                        {{ initial }}
                    </span>

                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-black text-kc-text">{{ user?.name }}</span>
                        <span class="mt-0.5 block truncate text-xs text-kc-text-subtle">{{ user?.email }}</span>
                        <span class="mt-2 block">
                            <KcBadge :variant="badge.variant" dot>{{ badge.label }}</KcBadge>
                        </span>
                    </span>
                </div>

                <div class="p-2">
                    <Link
                        :href="path(homeRoute)"
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-kc-text-body transition hover:bg-kc-surface-2 hover:text-kc-text focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
                        @click="close"
                    >
                        <LayoutDashboard class="h-4 w-4 shrink-0 text-kc-text-faint" aria-hidden="true" />
                        {{ t('user_menu.my_space') }}
                    </Link>

                    <Link
                        :href="path('profile.edit')"
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-kc-text-body transition hover:bg-kc-surface-2 hover:text-kc-text focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
                        @click="close"
                    >
                        <UserRound class="h-4 w-4 shrink-0 text-kc-text-faint" aria-hidden="true" />
                        {{ t('user_menu.my_profile') }}
                    </Link>

                    <Link
                        :href="path('logout')"
                        method="post"
                        as="button"
                        class="mt-1 flex w-full items-center gap-3 rounded-lg border-t border-kc-border-soft px-3 py-2.5 text-left text-sm font-medium text-kc-accent transition hover:bg-kc-accent-soft focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
                    >
                        <LogOut class="h-4 w-4 shrink-0" aria-hidden="true" />
                        {{ t('user_menu.logout') }}
                    </Link>
                </div>
            </div>
        </Transition>
    </div>
</template>
