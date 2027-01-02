<script setup>
import { Pause, Play } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';
import { t } from '@/utils/i18n';
import { duree as formaterDuree } from '@/utils/messagerie';

/**
 * Lecteur de message vocal : lecture / pause, barre de progression
 * cliquable, duree. Le fichier n'est charge qu'au premier appui.
 */
const props = defineProps({
    src: { type: String, required: true },
    duree: { type: Number, default: null },
    moi: { type: Boolean, default: false },
});

const audio = ref(null);
const enLecture = ref(false);
const position = ref(0);
const total = ref(props.duree ?? 0);
const ecoute = ref(false);
const chargement = ref(false);

const pourcentage = computed(() => (total.value ? Math.min(100, (position.value / total.value) * 100) : 0));

async function basculer() {
    if (!audio.value) {
        return;
    }

    if (enLecture.value) {
        audio.value.pause();

        return;
    }

    chargement.value = true;

    try {
        await audio.value.play();
        ecoute.value = true;
    } catch {
        // Lecture refusee (format non pris en charge) : on n'affiche pas d'etat en cours.
    } finally {
        chargement.value = false;
    }
}

function surMetadonnees() {
    if (Number.isFinite(audio.value?.duration) && audio.value.duration > 0) {
        total.value = audio.value.duration;
    }
}

function chercher(evenement) {
    if (!audio.value || !total.value) {
        return;
    }

    const cadre = evenement.currentTarget.getBoundingClientRect();
    audio.value.currentTime = ((evenement.clientX - cadre.left) / cadre.width) * total.value;
}

onBeforeUnmount(() => audio.value?.pause());
</script>

<template>
    <div class="flex min-w-[13rem] items-center gap-3 py-1">
        <audio
            ref="audio"
            :src="src"
            preload="none"
            @play="enLecture = true"
            @pause="enLecture = false"
            @ended="enLecture = false; position = 0"
            @loadedmetadata="surMetadonnees"
            @timeupdate="position = audio?.currentTime ?? 0"
        />
        <button
            type="button"
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
            :class="moi ? 'bg-kc-accent text-kc-accent-contrast' : 'bg-kc-inverse text-kc-inverse-text'"
            :aria-label="enLecture ? t('pages.messagerie.app.pause') : t('pages.messagerie.app.play')"
            @click="basculer"
        >
            <Pause v-if="enLecture" class="h-4 w-4" aria-hidden="true" />
            <Play v-else class="h-4 w-4 translate-x-px" aria-hidden="true" />
        </button>
        <div class="min-w-0 flex-1">
            <div
                class="relative h-1.5 cursor-pointer rounded-full bg-kc-border-strong"
                role="slider"
                :aria-label="t('pages.messagerie.app.voice_progress')"
                aria-valuemin="0"
                :aria-valuemax="Math.round(total)"
                :aria-valuenow="Math.round(position)"
                tabindex="0"
                @click="chercher"
            >
                <div class="absolute inset-y-0 left-0 rounded-full bg-kc-accent" :style="{ width: `${pourcentage}%` }" />
            </div>
            <p class="tabular mt-1 text-xs text-kc-text-subtle">
                {{ enLecture || position ? formaterDuree(position) : formaterDuree(total) }}
                <span v-if="ecoute && !enLecture" class="ml-1">· {{ t('pages.messagerie.app.listened') }}</span>
            </p>
        </div>
    </div>
</template>
