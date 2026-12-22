<script setup>
import { Link } from '@inertiajs/vue3';
import { computed, inject } from 'vue';
import KcTooltip from '@/Components/KcTooltip.vue';
import { t } from '@/utils/i18n';
import { isNavItemActive, navigationGroups } from '@/utils/navigation';

/**
 * Liste de navigation groupee : partagee par la barre laterale et par le
 * tiroir mobile. En version reduite, les intitules laissent place a un filet
 * et chaque icone porte une infobulle.
 */
const props = defineProps({
    items: { type: Array, default: () => [] },
    collapsed: { type: Boolean, default: false },
});

const emit = defineEmits(['navigate']);

const ziggyRoute = inject('route', null);
const groups = computed(() => navigationGroups(props.items));

function isActive(item) {
    return isNavItemActive(item, ziggyRoute);
}
</script>

<template>
    <div>
        <section v-for="(group, index) in groups" :key="group.key ?? index" :class="index > 0 ? 'mt-5' : ''">
            <p v-if="group.key && ! collapsed" class="mb-1 px-3 text-2xs font-medium text-kc-text-faint">
                {{ t(`nav.groups.${group.key}`) }}
            </p>
            <hr v-else-if="collapsed && index > 0" class="mx-3 mb-3 border-kc-border" />

            <ul class="space-y-0.5">
                <li v-for="item in group.items" :key="item.key">
                    <KcTooltip :text="t(item.label)" :disabled="! collapsed">
                        <Link
                            :href="route(item.route)"
                            class="group relative flex min-h-10 items-center gap-3 rounded-lg text-sm font-medium transition-colors duration-fast"
                            :class="[
                                collapsed ? 'justify-center px-2' : 'px-3',
                                isActive(item)
                                    ? 'bg-kc-surface-4 text-kc-text'
                                    : 'text-kc-text-muted hover:bg-kc-surface-3 hover:text-kc-text',
                            ]"
                            :aria-current="isActive(item) ? 'page' : undefined"
                            :aria-label="collapsed ? t(item.label) : undefined"
                            @click="emit('navigate')"
                        >
                            <component
                                :is="item.icon"
                                class="h-[1.125rem] w-[1.125rem] shrink-0"
                                :class="isActive(item) ? 'text-kc-accent-strong' : 'text-kc-text-faint group-hover:text-kc-text-muted'"
                                aria-hidden="true"
                            />
                            <span v-if="! collapsed" class="truncate">{{ t(item.label) }}</span>
                        </Link>
                    </KcTooltip>
                </li>
            </ul>
        </section>
    </div>
</template>
