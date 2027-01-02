<script setup>
import { Film, Image as ImageIcon, Mic, Paperclip, Send, Square, Trash2, X } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, ref } from 'vue';
import { t } from '@/utils/i18n';
import { duree as formaterDuree, taille } from '@/utils/messagerie';

/**
 * Zone de saisie : texte, photos (plusieurs, avec apercu), video, message
 * vocal (MediaRecorder). Le micro n'est ouvert que sur appui explicite.
 */
const props = defineProps({
    limites: { type: Object, required: true },
    desactive: { type: Boolean, default: false },
});

const emit = defineEmits(['envoyer', 'erreur', 'saisie']);

const texte = ref('');
const zone = ref(null);
const menuPieces = ref(false);
const champImages = ref(null);
const champVideo = ref(null);

/** Photos : { fichier, apercu } ; video : { fichier, apercu, duree } */
const photos = ref([]);
const video = ref(null);

const peutEnvoyer = computed(() => !props.desactive && (texte.value.trim() !== '' || photos.value.length > 0 || video.value !== null));

function ajuster() {
    const el = zone.value;

    if (!el) return;
    el.style.height = 'auto';
    el.style.height = `${Math.min(el.scrollHeight, 160)}px`;
}

function surTouche(e) {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
        e.preventDefault();
        envoyer();
    }
}

function choisirPhotos(e) {
    menuPieces.value = false;
    const limite = props.limites.images;
    const fichiers = Array.from(e.target.files ?? []);
    e.target.value = '';

    for (const fichier of fichiers) {
        if (photos.value.length >= limite.max_fichiers) {
            emit('erreur', t('pages.messagerie.app.errors.too_many_photos', { max: limite.max_fichiers }));
            break;
        }

        if (!limite.mimes.includes(fichier.type)) {
            emit('erreur', t('pages.messagerie.app.errors.photo_format'));
            continue;
        }

        if (fichier.size > limite.taille_max_ko * 1024) {
            emit('erreur', t('pages.messagerie.app.errors.photo_size', { taille: taille(limite.taille_max_ko * 1024) }));
            continue;
        }

        photos.value.push({ fichier, apercu: URL.createObjectURL(fichier) });
    }

    video.value = null;
}

function retirerPhoto(index) {
    URL.revokeObjectURL(photos.value[index].apercu);
    photos.value.splice(index, 1);
}

function choisirVideo(e) {
    menuPieces.value = false;
    const limite = props.limites.video;
    const fichier = e.target.files?.[0];
    e.target.value = '';

    if (!fichier) return;

    if (!limite.mimes.includes(fichier.type)) {
        emit('erreur', t('pages.messagerie.app.errors.video_format'));

        return;
    }

    if (fichier.size > limite.taille_max_ko * 1024) {
        emit('erreur', t('pages.messagerie.app.errors.video_size', { taille: taille(limite.taille_max_ko * 1024) }));

        return;
    }

    const apercu = URL.createObjectURL(fichier);
    const sonde = document.createElement('video');
    sonde.preload = 'metadata';
    sonde.onloadedmetadata = () => {
        const secondes = Math.round(sonde.duration || 0);

        if (secondes > limite.duree_max_secondes) {
            URL.revokeObjectURL(apercu);
            emit('erreur', t('pages.messagerie.app.errors.video_duration', { duree: formaterDuree(limite.duree_max_secondes) }));

            return;
        }

        photos.value.forEach((p) => URL.revokeObjectURL(p.apercu));
        photos.value = [];
        video.value = { fichier, apercu, duree: secondes };
    };
    sonde.onerror = () => {
        URL.revokeObjectURL(apercu);
        emit('erreur', t('pages.messagerie.app.errors.video_format'));
    };
    sonde.src = apercu;
}

function retirerVideo() {
    if (video.value) URL.revokeObjectURL(video.value.apercu);
    video.value = null;
}

function vider() {
    texte.value = '';
    photos.value.forEach((p) => URL.revokeObjectURL(p.apercu));
    photos.value = [];

    if (video.value) URL.revokeObjectURL(video.value.apercu);
    video.value = null;
    nextTick(ajuster);
}

function envoyer() {
    if (!peutEnvoyer.value) return;

    emit('envoyer', {
        contenu: texte.value.trim(),
        images: photos.value.map((p) => p.fichier),
        apercus: photos.value.map((p) => p.apercu),
        video: video.value?.fichier ?? null,
        apercuVideo: video.value?.apercu ?? null,
        duree: video.value?.duree ?? null,
    });

    // Les apercus restent valables pour la bulle optimiste : on ne les revoque pas ici.
    texte.value = '';
    photos.value = [];
    video.value = null;
    nextTick(() => {
        ajuster();
        zone.value?.focus();
    });
}

/* ---------- Message vocal ---------- */

const enregistrement = ref(null); // { recorder, debut, morceaux, flux }
const secondes = ref(0);
const vocal = ref(null); // { blob, url, duree, mime }
let minuterie = null;

const formatsAudio = ['audio/webm;codecs=opus', 'audio/ogg;codecs=opus', 'audio/mp4', 'audio/webm'];

function formatPrisEnCharge() {
    if (typeof window.MediaRecorder === 'undefined') return null;

    return formatsAudio.find((f) => window.MediaRecorder.isTypeSupported?.(f)) ?? '';
}

async function demarrerVocal() {
    const format = formatPrisEnCharge();

    if (format === null || !navigator.mediaDevices?.getUserMedia) {
        emit('erreur', t('pages.messagerie.app.errors.voice_unsupported'));

        return;
    }

    let flux;

    try {
        flux = await navigator.mediaDevices.getUserMedia({ audio: true });
    } catch (erreur) {
        emit('erreur', erreur?.name === 'NotAllowedError'
            ? t('pages.messagerie.app.errors.mic_denied')
            : t('pages.messagerie.app.errors.mic_unavailable'));

        return;
    }

    const recorder = new MediaRecorder(flux, format ? { mimeType: format } : undefined);
    const morceaux = [];
    recorder.ondataavailable = (e) => { if (e.data.size) morceaux.push(e.data); };
    recorder.onstop = () => {
        flux.getTracks().forEach((piste) => piste.stop());

        if (enregistrement.value?.annule) {
            enregistrement.value = null;

            return;
        }

        const mime = (recorder.mimeType || format || 'audio/webm').split(';')[0];
        const blob = new Blob(morceaux, { type: mime });
        vocal.value = { blob, url: URL.createObjectURL(blob), duree: secondes.value, mime };
        enregistrement.value = null;
    };

    recorder.start(250);
    secondes.value = 0;
    enregistrement.value = { recorder, flux, annule: false };
    minuterie = window.setInterval(() => {
        secondes.value += 1;

        if (secondes.value >= props.limites.audio.duree_max_secondes) arreterVocal();
    }, 1000);
}

function arreterVocal() {
    window.clearInterval(minuterie);
    enregistrement.value?.recorder.state !== 'inactive' && enregistrement.value?.recorder.stop();
}

function annulerVocal() {
    window.clearInterval(minuterie);

    if (enregistrement.value) {
        enregistrement.value.annule = true;
        enregistrement.value.recorder.stop();
    }

    if (vocal.value) {
        URL.revokeObjectURL(vocal.value.url);
        vocal.value = null;
    }
}

function envoyerVocal() {
    if (!vocal.value) return;

    const extension = { 'audio/ogg': 'ogg', 'audio/mp4': 'm4a' }[vocal.value.mime] ?? 'webm';
    const fichier = new File([vocal.value.blob], `vocal.${extension}`, { type: vocal.value.mime });

    emit('envoyer', { contenu: '', audio: fichier, apercuAudio: vocal.value.url, duree: Math.max(1, vocal.value.duree) });
    vocal.value = null;
}

onBeforeUnmount(() => {
    annulerVocal();
    vider();
});

defineExpose({ focus: () => zone.value?.focus() });
</script>

<template>
    <div class="border-t border-kc-border bg-kc-surface-2 px-3 py-2.5 sm:px-4">
        <!-- Apercus avant envoi -->
        <div v-if="photos.length || video" class="mb-2 flex gap-2 overflow-x-auto pb-1">
            <div v-for="(photo, index) in photos" :key="photo.apercu" class="relative h-20 w-20 shrink-0 overflow-hidden rounded-lg bg-kc-surface-3">
                <img :src="photo.apercu" :alt="t('pages.messagerie.app.photo_alt')" class="h-full w-full object-cover" />
                <button type="button" class="absolute right-1 top-1 rounded-full bg-black/60 p-1 text-white" :aria-label="t('pages.messagerie.app.remove')" @click="retirerPhoto(index)"><X class="h-3.5 w-3.5" aria-hidden="true" /></button>
            </div>
            <div v-if="video" class="relative h-20 w-32 shrink-0 overflow-hidden rounded-lg bg-black">
                <video :src="video.apercu" class="h-full w-full object-cover" muted playsinline preload="metadata" />
                <span class="tabular absolute bottom-1 left-1 rounded bg-black/60 px-1 text-xs text-white">{{ formaterDuree(video.duree) }}</span>
                <button type="button" class="absolute right-1 top-1 rounded-full bg-black/60 p-1 text-white" :aria-label="t('pages.messagerie.app.remove')" @click="retirerVideo"><X class="h-3.5 w-3.5" aria-hidden="true" /></button>
            </div>
        </div>

        <!-- Enregistrement vocal en cours -->
        <div v-if="enregistrement" class="flex items-center gap-3">
            <button type="button" class="kc-icon-button text-kc-danger" :aria-label="t('pages.messagerie.app.voice_cancel')" @click="annulerVocal"><Trash2 class="h-5 w-5" aria-hidden="true" /></button>
            <span class="h-2.5 w-2.5 animate-pulse rounded-full bg-kc-danger" aria-hidden="true" />
            <span class="tabular flex-1 text-sm font-medium text-kc-text" role="timer" aria-live="off">{{ t('pages.messagerie.app.voice_recording') }} {{ formaterDuree(secondes) }}</span>
            <button type="button" class="flex h-11 w-11 items-center justify-center rounded-full bg-kc-danger-solid text-white" :aria-label="t('pages.messagerie.app.voice_stop')" @click="arreterVocal"><Square class="h-4 w-4" aria-hidden="true" /></button>
        </div>

        <!-- Pre-ecoute du vocal -->
        <div v-else-if="vocal" class="flex items-center gap-3">
            <button type="button" class="kc-icon-button text-kc-danger" :aria-label="t('pages.messagerie.app.voice_cancel')" @click="annulerVocal"><Trash2 class="h-5 w-5" aria-hidden="true" /></button>
            <audio :src="vocal.url" controls class="h-10 min-w-0 flex-1" />
            <button type="button" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-kc-accent text-kc-accent-contrast" :aria-label="t('pages.messagerie.app.send')" @click="envoyerVocal"><Send class="h-5 w-5" aria-hidden="true" /></button>
        </div>

        <!-- Saisie -->
        <div v-else class="flex items-end gap-2">
            <div class="relative">
                <button type="button" class="kc-icon-button h-11" :aria-label="t('pages.messagerie.app.attach')" :aria-expanded="menuPieces" :disabled="desactive" @click="menuPieces = !menuPieces"><Paperclip class="h-5 w-5" aria-hidden="true" /></button>
                <div v-if="menuPieces" class="kc-popover bottom-full left-0 right-auto mb-2 w-48 p-1 text-sm" @keydown.esc="menuPieces = false">
                    <button type="button" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 hover:bg-kc-surface-3" @click="champImages?.click()"><ImageIcon class="h-4 w-4 text-kc-info" aria-hidden="true" /> {{ t('pages.messagerie.app.photos') }}</button>
                    <button type="button" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 hover:bg-kc-surface-3" @click="champVideo?.click()"><Film class="h-4 w-4 text-kc-accent-strong" aria-hidden="true" /> {{ t('pages.messagerie.app.video') }}</button>
                </div>
                <input ref="champImages" type="file" class="hidden" multiple :accept="limites.images.mimes.join(',')" @change="choisirPhotos" />
                <input ref="champVideo" type="file" class="hidden" :accept="limites.video.mimes.join(',')" @change="choisirVideo" />
            </div>
            <label for="kc-composeur" class="sr-only">{{ t('pages.messagerie.show.message_label') }}</label>
            <textarea
                id="kc-composeur"
                ref="zone"
                v-model="texte"
                rows="1"
                :maxlength="limites.texte_max"
                :disabled="desactive"
                :placeholder="t('pages.messagerie.show.message_placeholder')"
                class="kc-control min-h-11 flex-1 resize-none rounded-2xl py-2.5"
                @input="ajuster(); emit('saisie')"
                @keydown="surTouche"
            />
            <button
                v-if="peutEnvoyer"
                type="button"
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-kc-accent text-kc-accent-contrast hover:bg-kc-accent-hover"
                :aria-label="t('pages.messagerie.app.send')"
                @click="envoyer"
            ><Send class="h-5 w-5" aria-hidden="true" /></button>
            <button
                v-else
                type="button"
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-kc-inverse text-kc-inverse-text"
                :aria-label="t('pages.messagerie.app.voice_record')"
                :disabled="desactive"
                @click="demarrerVocal"
            ><Mic class="h-5 w-5" aria-hidden="true" /></button>
        </div>
    </div>
</template>
