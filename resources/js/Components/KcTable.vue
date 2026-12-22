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
});
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-kc-border bg-kc-surface">
        <!-- Focalisable pour defiler au clavier ; `relative` retient les textes `sr-only`. -->
        <div class="relative overflow-x-auto" role="region" :aria-label="caption" tabindex="0">
            <table class="w-full border-collapse text-left text-sm">
                <caption v-if="caption" class="sr-only">{{ caption }}</caption>

                <thead v-if="$slots.head" class="border-b border-kc-border bg-kc-surface-2">
                    <slot name="head" />
                </thead>

                <tbody class="divide-y divide-kc-border-soft">
                    <slot />
                </tbody>
            </table>
        </div>
    </div>
</template>
