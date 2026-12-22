<script setup>
import { Link } from '@inertiajs/vue3';
import { computed, inject } from 'vue';
import { Menu } from 'lucide-vue-next';
import { t } from '@/utils/i18n';
import { isNavItemActive } from '@/utils/navigation';

/**
 * Barre de navigation du bas (telephone et tablette).
 *
 * Reprend les entrees les plus utilisees du role ; « Menu » ouvre le tiroir,
 * qui contient la navigation complete.
 */
const props = defineProps({
    items: { type: Array, default: () => [] },
    menuOpen: { type: Boolean, default: false },
});

const emit = defineEmits(['menu']);

const ziggyRoute = inject('route', null);
const shortcuts = computed(() => props.items.filter((item) => item.mobile));

function isActive(item) {
    return isNavItemActive(item, ziggyRoute);
}

const itemClasses = 'flex min-h-14 w-full flex-col items-center justify-center gap-1 whitespace-nowrap px-1 text-2xs font-medium transition-colors duration-fast';
</script>

<template>
    <nav
        class="fixed inset-x-0 bottom-0 z-nav border-t border-kc-border bg-kc-surface pb-[env(safe-area-inset-bottom)] lg:hidden"
        :aria-label="t('nav.main_mobile')"
    >
        <ul class="mx-auto flex max-w-xl">
            <li v-for="item in shortcuts" :key="item.key" class="flex-auto">
                <Link
                    :href="route(item.route)"
                    :class="[itemClasses, isActive(item) ? 'text-kc-accent-strong' : 'text-kc-text-subtle hover:text-kc-text']"
                    :aria-current="isActive(item) ? 'page' : undefined"
                >
                    <component :is="item.icon" class="h-5 w-5" aria-hidden="true" />
                    {{ t(item.mobile) }}
                </Link>
            </li>
            <li class="flex-auto">
                <button
                    type="button"
                    :class="[itemClasses, 'text-kc-text-subtle hover:text-kc-text']"
                    :aria-expanded="menuOpen"
                    aria-controls="navigation-mobile"
                    @click="emit('menu')"
                >
                    <Menu class="h-5 w-5" aria-hidden="true" />
                    {{ t('nav.menu') }}
                </button>
            </li>
        </ul>
    </nav>
</template>
