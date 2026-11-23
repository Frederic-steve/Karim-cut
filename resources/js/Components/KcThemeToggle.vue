<script setup>
import { computed } from 'vue';
import { Moon, Sun } from 'lucide-vue-next';
import { THEME_DARK, theme, toggleTheme } from '@/utils/theme';

const props = defineProps({
    /**
     * Variante « sur fond sombre » : le bouton reste lisible sur une image
     * ou une surface toujours sombre (page d'accueil, hero, pied de page).
     */
    inverted: {
        type: Boolean,
        default: false,
    },
});

const isDark = computed(() => theme.value === THEME_DARK);

const label = computed(() =>
    isDark.value ? 'Activer le theme clair' : 'Activer le theme sombre',
);

const classes = computed(() =>
    props.inverted
        ? 'border-white/40 bg-white/10 text-white hover:bg-white/20'
        : 'border-kc-border-strong bg-kc-surface text-kc-text-muted hover:bg-kc-surface-2 hover:text-kc-text',
);
</script>

<template>
    <button
        type="button"
        class="inline-flex h-10 w-10 items-center justify-center rounded-lg border transition focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30"
        :class="classes"
        :aria-label="label"
        :title="label"
        @click="toggleTheme()"
    >
        <Sun v-if="isDark" class="h-4 w-4" aria-hidden="true" />
        <Moon v-else class="h-4 w-4" aria-hidden="true" />
    </button>
</template>
