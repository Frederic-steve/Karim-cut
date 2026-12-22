<script setup>
import { computed } from 'vue';
import { PanelLeftClose, PanelLeftOpen } from 'lucide-vue-next';
import KcLogo from '@/Components/KcLogo.vue';
import KcNavList from '@/Components/KcNavList.vue';
import KcTooltip from '@/Components/KcTooltip.vue';
import { t } from '@/utils/i18n';

/**
 * Barre laterale de l'espace connecte.
 *
 * Toujours en obsidienne (classe `dark` locale) : elle ancre la page dans
 * les deux themes. L'etat reduit est detenu par le gabarit et memorise dans
 * le navigateur. Sous `lg`, elle laisse place a la barre du bas et au tiroir.
 */
const props = defineProps({
    items: {
        type: Array,
        default: () => [],
    },
    /** Libelle de l'espace, affiche sous le logo. */
    spaceLabel: {
        type: String,
        default: null,
    },
    homeHref: {
        type: String,
        required: true,
    },
    /** Version reduite (icones seules). */
    collapsed: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:collapsed']);

const toggleLabel = computed(() => (props.collapsed ? t('nav.expand') : t('nav.collapse')));
</script>

<template>
    <nav class="dark flex h-full flex-col border-r border-kc-border bg-kc-cream text-kc-text" :aria-label="t('nav.sidebar')">
        <div class="flex h-16 shrink-0 items-center" :class="collapsed ? 'justify-center' : 'px-5'">
            <KcLogo :href="homeHref" size="sm" :compact="collapsed" :subtitle="spaceLabel" />
        </div>

        <div class="flex-1 overflow-y-auto px-3 py-3">
            <KcNavList :items="items" :collapsed="collapsed" />
        </div>

        <div class="shrink-0 border-t border-kc-border p-3">
            <KcTooltip :text="toggleLabel" :disabled="! collapsed">
                <button
                    type="button"
                    class="flex min-h-10 w-full items-center gap-3 rounded-lg text-sm font-medium text-kc-text-subtle transition-colors duration-fast hover:bg-kc-surface-3 hover:text-kc-text"
                    :class="collapsed ? 'justify-center px-2' : 'px-3'"
                    :aria-label="toggleLabel"
                    :aria-expanded="! collapsed"
                    @click="emit('update:collapsed', ! collapsed)"
                >
                    <component :is="collapsed ? PanelLeftOpen : PanelLeftClose" class="h-[1.125rem] w-[1.125rem] shrink-0" aria-hidden="true" />
                    <span v-if="! collapsed">{{ t('nav.collapse_short') }}</span>
                </button>
            </KcTooltip>
        </div>
    </nav>
</template>
