<script setup>
import { ref, watch } from 'vue';
import KcMonogram from '@/Components/KcMonogram.vue';

/**
 * Photo avec repli de marque.
 *
 * Sans photo, ou si le fichier est introuvable, le cadre affiche le peigne
 * et le monogramme : jamais d'image cassee ni de fausse photo.
 * Le parent fixe le format (aspect-*) sur le composant.
 */
const props = defineProps({
    src: { type: String, default: null },
    alt: { type: String, default: '' },
    /** La photo principale d'une page se charge en priorite. */
    eager: { type: Boolean, default: false },
    /** Leger rapprochement au survol du parent `group` (cartes cliquables). */
    zoom: { type: Boolean, default: false },
});

const failed = ref(false);

watch(() => props.src, () => {
    failed.value = false;
});
</script>

<template>
    <div class="relative overflow-hidden bg-kc-surface-3">
        <img
            v-if="src && ! failed"
            :src="src"
            :alt="alt"
            class="absolute inset-0 h-full w-full object-cover"
            :class="zoom ? 'transition-transform duration-slow ease-brand group-hover:scale-[1.03]' : ''"
            :loading="eager ? 'eager' : 'lazy'"
            :fetchpriority="eager ? 'high' : undefined"
            decoding="async"
            @error="failed = true"
        />

        <div v-else class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
            <KcMonogram class="h-9 w-9 opacity-25" />
            <span class="kc-comb absolute inset-x-0 bottom-0 rotate-180 text-kc-accent-border" />
        </div>
    </div>
</template>
