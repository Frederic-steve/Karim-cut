<script setup>
import { ChevronLeft, ChevronRight, Download, X, ZoomIn, ZoomOut } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { t } from '@/utils/i18n';

/**
 * Visionneuse plein ecran : zoom (bouton, molette, double clic), image
 * precedente / suivante, telechargement, fermeture par Echap.
 */
const props = defineProps({
    images: { type: Array, default: () => [] },
    index: { type: Number, default: 0 },
});

const emit = defineEmits(['fermer']);

const courant = ref(props.index);
const zoom = ref(1);
const bouton = ref(null);

const image = computed(() => props.images[courant.value] ?? null);
const lienTelechargement = computed(() => (image.value ? `${image.value.url}${image.value.url.includes('?') ? '&' : '?'}telecharger=1` : null));

watch(courant, () => { zoom.value = 1; });

function aller(pas) {
    courant.value = (courant.value + pas + props.images.length) % props.images.length;
}

function surTouche(e) {
    if (e.key === 'Escape') emit('fermer');
    if (e.key === 'ArrowRight' && props.images.length > 1) aller(1);
    if (e.key === 'ArrowLeft' && props.images.length > 1) aller(-1);
}

function molette(e) {
    zoom.value = Math.min(4, Math.max(1, zoom.value + (e.deltaY < 0 ? 0.25 : -0.25)));
}

onMounted(() => {
    window.addEventListener('keydown', surTouche);
    bouton.value?.focus();
});
onBeforeUnmount(() => window.removeEventListener('keydown', surTouche));
</script>

<template>
    <div class="fixed inset-0 z-modal flex flex-col bg-black/95" role="dialog" aria-modal="true" :aria-label="t('pages.messagerie.app.viewer')">
        <div class="flex items-center justify-between gap-2 p-3 text-white">
            <p class="tabular text-sm text-white/70">{{ courant + 1 }} / {{ images.length }}</p>
            <div class="flex items-center gap-1">
                <button type="button" class="rounded-full p-2 hover:bg-white/10" :aria-label="t('pages.messagerie.app.zoom_out')" @click="zoom = Math.max(1, zoom - 0.5)"><ZoomOut class="h-5 w-5" aria-hidden="true" /></button>
                <button type="button" class="rounded-full p-2 hover:bg-white/10" :aria-label="t('pages.messagerie.app.zoom_in')" @click="zoom = Math.min(4, zoom + 0.5)"><ZoomIn class="h-5 w-5" aria-hidden="true" /></button>
                <a v-if="lienTelechargement" :href="lienTelechargement" class="rounded-full p-2 hover:bg-white/10" :aria-label="t('pages.messagerie.app.download')"><Download class="h-5 w-5" aria-hidden="true" /></a>
                <button ref="bouton" type="button" class="rounded-full p-2 hover:bg-white/10" :aria-label="t('pages.messagerie.app.close')" @click="emit('fermer')"><X class="h-5 w-5" aria-hidden="true" /></button>
            </div>
        </div>
        <div class="relative flex flex-1 items-center justify-center overflow-auto" @wheel.prevent="molette">
            <img
                v-if="image"
                :src="image.url"
                :alt="t('pages.messagerie.app.photo_alt')"
                class="max-h-full max-w-full select-none object-contain transition-transform duration-base"
                :style="{ transform: `scale(${zoom})` }"
                @dblclick="zoom = zoom > 1 ? 1 : 2"
            />
            <template v-if="images.length > 1">
                <button type="button" class="absolute left-2 rounded-full bg-white/10 p-2 text-white hover:bg-white/20" :aria-label="t('pages.messagerie.app.previous')" @click="aller(-1)"><ChevronLeft class="h-6 w-6" aria-hidden="true" /></button>
                <button type="button" class="absolute right-2 rounded-full bg-white/10 p-2 text-white hover:bg-white/20" :aria-label="t('pages.messagerie.app.next')" @click="aller(1)"><ChevronRight class="h-6 w-6" aria-hidden="true" /></button>
            </template>
        </div>
    </div>
</template>
