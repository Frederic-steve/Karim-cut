<script setup>
import { AlertCircle, Check, CheckCheck, ChevronDown, Clock3, Copy, Pencil, Play, RotateCcw } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import KcLecteurAudio from '@/Components/Messagerie/KcLecteurAudio.vue';
import { t } from '@/utils/i18n';
import { duree } from '@/utils/messagerie';

/**
 * Bulle d'un message : texte, photos, video ou vocal, avec l'etat d'envoi
 * (horloge, une coche, deux coches) et la modification en place.
 */
const props = defineProps({
    message: { type: Object, required: true },
    /** Enregistre la modification ; renvoie une promesse (rejetee en cas d'echec). */
    surModification: { type: Function, default: null },
});

const emit = defineEmits(['reessayer', 'ouvrir-image']);

const moi = computed(() => props.message.de_moi);
const images = computed(() => (props.message.pieces ?? []).filter((p) => p.type === 'image'));
const video = computed(() => (props.message.pieces ?? []).find((p) => p.type === 'video'));
const audio = computed(() => (props.message.pieces ?? []).find((p) => p.type === 'audio'));

const heure = computed(() => {
    const date = props.message.envoye_le ? new Date(props.message.envoye_le) : new Date();

    return date.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
});

const luA = computed(() => props.message.lu_le
    ? new Date(props.message.lu_le).toLocaleString(undefined, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })
    : null);

/** Modifiable : son propre texte, envoye, dans le delai annonce par le serveur. */
const maintenant = ref(Date.now());
let horloge = null;
const modifiable = computed(() => moi.value
    && !props.message.etat
    && props.message.contenu
    && props.message.modifiable_jusqu_a
    && new Date(props.message.modifiable_jusqu_a).getTime() > maintenant.value);

const menuOuvert = ref(false);
const enEdition = ref(false);
const brouillon = ref('');
const zoneEdition = ref(null);
const enregistrement = ref(false);

function ouvrirEdition() {
    menuOuvert.value = false;
    brouillon.value = props.message.contenu ?? '';
    enEdition.value = true;
    nextTick(() => zoneEdition.value?.focus());
}

function annulerEdition() {
    enEdition.value = false;
}

async function enregistrer() {
    const texte = brouillon.value.trim();

    if (!texte || texte === props.message.contenu) {
        enEdition.value = false;

        return;
    }

    enregistrement.value = true;

    try {
        await props.surModification?.(props.message, texte);
        enEdition.value = false;
    } catch {
        // L'erreur est affichee par la page ; la zone reste ouverte.
    } finally {
        enregistrement.value = false;
    }
}

function surTouche(evenement) {
    if (evenement.key === 'Escape') {
        annulerEdition();
    } else if (evenement.key === 'Enter' && !evenement.shiftKey) {
        evenement.preventDefault();
        enregistrer();
    }
}

async function copier() {
    menuOuvert.value = false;

    try {
        await navigator.clipboard.writeText(props.message.contenu ?? '');
    } catch {
        // Presse-papiers indisponible : rien a faire.
    }
}

/** La video n'est chargee (metadonnees) qu'une fois visible a l'ecran. */
const cadreVideo = ref(null);
const videoVisible = ref(false);
let observateur = null;

onMounted(() => {
    horloge = window.setInterval(() => { maintenant.value = Date.now(); }, 30000);

    if (cadreVideo.value && 'IntersectionObserver' in window) {
        observateur = new IntersectionObserver((entrees) => {
            if (entrees.some((e) => e.isIntersecting)) {
                videoVisible.value = true;
                observateur?.disconnect();
            }
        }, { rootMargin: '200px' });
        observateur.observe(cadreVideo.value);
    } else {
        videoVisible.value = true;
    }
});

onBeforeUnmount(() => {
    window.clearInterval(horloge);
    observateur?.disconnect();
});
</script>

<template>
    <div class="group flex px-3 sm:px-6" :class="moi ? 'justify-end' : 'justify-start'">
        <div
            class="relative max-w-[85%] rounded-2xl px-3 pb-1.5 pt-2 text-[0.9375rem] leading-6 shadow-xs sm:max-w-[70%]"
            :class="[
                moi ? 'rounded-br-md bg-kc-accent-soft text-kc-text' : 'rounded-bl-md bg-kc-surface text-kc-text',
                message.etat === 'echec' ? 'ring-1 ring-kc-danger' : '',
            ]"
        >
            <!-- Menu : modifier, copier -->
            <div v-if="message.contenu && !message.etat && !enEdition" class="absolute right-1 top-1 opacity-0 transition-opacity focus-within:opacity-100 group-hover:opacity-100">
                <button
                    type="button"
                    class="flex h-7 w-7 items-center justify-center rounded-full bg-kc-surface/90 text-kc-text-muted shadow-xs hover:text-kc-text"
                    :aria-label="t('pages.messagerie.app.menu')"
                    :aria-expanded="menuOuvert"
                    @click="menuOuvert = !menuOuvert"
                >
                    <ChevronDown class="h-4 w-4" aria-hidden="true" />
                </button>
                <div v-if="menuOuvert" class="kc-popover right-0 mt-1 w-44 p-1 text-sm" role="menu" @keydown.esc="menuOuvert = false">
                    <button v-if="modifiable" type="button" role="menuitem" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left hover:bg-kc-surface-3" @click="ouvrirEdition">
                        <Pencil class="h-4 w-4" aria-hidden="true" /> {{ t('pages.messagerie.app.edit') }}
                    </button>
                    <button type="button" role="menuitem" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left hover:bg-kc-surface-3" @click="copier">
                        <Copy class="h-4 w-4" aria-hidden="true" /> {{ t('pages.messagerie.app.copy') }}
                    </button>
                </div>
            </div>

            <!-- Photos -->
            <div v-if="images.length" class="-mx-1 mb-1 grid gap-1" :class="images.length > 1 ? 'grid-cols-2' : ''">
                <button
                    v-for="(image, index) in images.slice(0, 4)"
                    :key="image.id ?? image.url"
                    type="button"
                    class="relative overflow-hidden rounded-xl bg-kc-surface-3"
                    :class="images.length === 1 ? 'max-h-80' : 'aspect-square'"
                    :aria-label="t('pages.messagerie.app.open_photo')"
                    @click="emit('ouvrir-image', images, index)"
                >
                    <img :src="image.url" :alt="t('pages.messagerie.app.photo_alt')" class="h-full w-full object-cover" loading="lazy" decoding="async" />
                    <span v-if="index === 3 && images.length > 4" class="absolute inset-0 flex items-center justify-center bg-black/55 text-xl font-semibold text-white">+{{ images.length - 4 }}</span>
                </button>
            </div>

            <!-- Video : chargee seulement une fois visible -->
            <div v-if="video" ref="cadreVideo" class="-mx-1 mb-1 overflow-hidden rounded-xl bg-black">
                <video
                    v-if="videoVisible"
                    :src="video.url"
                    controls
                    playsinline
                    preload="metadata"
                    class="max-h-80 w-full"
                />
                <div v-else class="flex aspect-video items-center justify-center text-white/80"><Play class="h-10 w-10" aria-hidden="true" /></div>
                <p v-if="video.duree" class="px-2 py-1 text-xs text-white/80">{{ duree(video.duree) }}</p>
            </div>

            <!-- Vocal -->
            <KcLecteurAudio v-if="audio" :src="audio.url" :duree="audio.duree" :moi="moi" class="mb-1" />

            <!-- Texte, ou zone de modification -->
            <div v-if="enEdition" class="min-w-[14rem]">
                <label :for="`edition-${message.id}`" class="sr-only">{{ t('pages.messagerie.app.edit') }}</label>
                <textarea
                    :id="`edition-${message.id}`"
                    ref="zoneEdition"
                    v-model="brouillon"
                    rows="3"
                    maxlength="3000"
                    class="kc-control min-h-0 resize-none text-[0.9375rem]"
                    @keydown="surTouche"
                />
                <div class="mt-2 flex justify-end gap-2">
                    <button type="button" class="rounded-lg px-3 py-1.5 text-sm font-medium text-kc-text-muted hover:bg-kc-surface-3" @click="annulerEdition">{{ t('pages.messagerie.app.cancel') }}</button>
                    <button type="button" class="rounded-lg bg-kc-accent px-3 py-1.5 text-sm font-semibold text-kc-accent-contrast hover:bg-kc-accent-hover disabled:opacity-60" :disabled="enregistrement" @click="enregistrer">{{ t('pages.messagerie.app.save') }}</button>
                </div>
            </div>
            <p v-else-if="message.contenu" class="whitespace-pre-wrap break-words pr-6">{{ message.contenu }}</p>

            <!-- Heure, mention « Modifie », etat -->
            <div class="mt-0.5 flex items-center justify-end gap-1 text-xs text-kc-text-subtle">
                <span v-if="message.modifie_le" class="italic">{{ t('pages.messagerie.app.edited') }}</span>
                <time :datetime="message.envoye_le" class="tabular">{{ heure }}</time>
                <template v-if="moi">
                    <Clock3 v-if="message.etat === 'envoi'" class="h-3.5 w-3.5" :aria-label="t('pages.messagerie.app.status_sending')" />
                    <AlertCircle v-else-if="message.etat === 'echec'" class="h-3.5 w-3.5 text-kc-danger" :aria-label="t('pages.messagerie.app.status_failed')" />
                    <CheckCheck v-else-if="message.lu_le" class="h-4 w-4 text-kc-info" :aria-label="t('pages.messagerie.app.status_read', { date: luA })" />
                    <Check v-else class="h-4 w-4" :aria-label="t('pages.messagerie.app.status_sent')" />
                </template>
            </div>
            <p v-if="moi && message.lu_le" class="sr-only">{{ t('pages.messagerie.app.status_read', { date: luA }) }}</p>

            <div v-if="message.etat === 'echec'" class="mt-1 flex items-center justify-end gap-2 text-xs text-kc-danger">
                <span>{{ message.erreur ?? t('pages.messagerie.app.status_failed') }}</span>
                <button type="button" class="inline-flex items-center gap-1 font-semibold underline" @click="emit('reessayer', message)">
                    <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" /> {{ t('pages.messagerie.app.retry') }}
                </button>
            </div>
            <div v-if="message.etat === 'envoi' && message.progression !== undefined && message.progression !== null" class="mt-1 h-1 overflow-hidden rounded-full bg-kc-surface-4">
                <div class="h-full bg-kc-accent transition-all" :style="{ width: `${message.progression}%` }" />
            </div>
        </div>
    </div>
</template>
