<script setup>
/**
 * Enveloppe de tableau.
 *
 * Uniformise le chrome des tableaux (bordure, en-tete, separation des lignes,
 * defilement horizontal) et garantit un en-tete de tableau accessible.
 * Le contenu des cellules reste libre : le composant ne fait que porter
 * la structure et les styles.
 */
defineProps({
    caption: {
        type: String,
        default: null,
    },
    dense: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div class="overflow-hidden rounded-lg border border-kc-border bg-kc-surface shadow-card">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <caption v-if="caption" class="sr-only">{{ caption }}</caption>

                <thead v-if="$slots.head" class="bg-kc-surface-2">
                    <slot name="head" />
                </thead>

                <tbody :class="dense ? '' : 'divide-y divide-kc-border-soft'">
                    <slot />
                </tbody>
            </table>
        </div>
    </div>
</template>
