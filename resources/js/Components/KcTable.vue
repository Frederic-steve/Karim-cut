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
    <div class="overflow-hidden rounded-lg border border-stone-200 bg-white shadow-card">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <caption v-if="caption" class="sr-only">{{ caption }}</caption>

                <thead v-if="$slots.head" class="bg-stone-50">
                    <slot name="head" />
                </thead>

                <tbody :class="dense ? '' : 'divide-y divide-stone-100'">
                    <slot />
                </tbody>
            </table>
        </div>
    </div>
</template>
