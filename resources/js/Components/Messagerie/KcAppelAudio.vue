<script setup>
import { usePage } from '@inertiajs/vue3';
import { Mic, MicOff, Phone, PhoneOff } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import KcAvatar from '@/Components/KcAvatar.vue';
import { accepter, appel, basculerMicro, initialiserAppels, raccrocher, refuser } from '@/utils/appel';
import { t } from '@/utils/i18n';
import { duree } from '@/utils/messagerie';

/**
 * Ecran d'appel audio (entrant, sortant, en cours), monte une fois dans la
 * mise en page : un appel entrant s'affiche quelle que soit la page.
 */
const page = usePage();
const maintenant = ref(Date.now());
let horloge = null;

const visible = computed(() => appel.phase !== 'repos');
const nom = computed(() => appel.infos?.interlocuteur?.nom ?? '');
const photo = computed(() => appel.infos?.interlocuteur?.photo ?? null);

const statut = computed(() => {
    if (appel.phase === 'en_cours') {
        return appel.message === 'reconnexion'
            ? t('pages.messagerie.calls.reconnecting')
            : duree((maintenant.value - (appel.debut ?? maintenant.value)) / 1000);
    }

    if (appel.phase === 'fin') {
        const cles = ['termine', 'annule', 'refuse', 'manque', 'erreur', 'micro_refuse', 'micro_indisponible'];

        return cles.includes(appel.message) ? t(`pages.messagerie.calls.end.${appel.message}`) : (appel.message || t('pages.messagerie.calls.end.termine'));
    }

    return t(`pages.messagerie.calls.phase.${appel.phase}`);
});

onMounted(() => {
    initialiserAppels(page.props.auth?.user?.id);
    horloge = window.setInterval(() => { maintenant.value = Date.now(); }, 1000);
});

onBeforeUnmount(() => window.clearInterval(horloge));
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0 translate-y-4"
        leave-active-class="transition duration-150 ease-in"
        leave-to-class="opacity-0 translate-y-4"
    >
        <div
            v-if="visible"
            class="dark fixed inset-x-3 bottom-20 z-modal mx-auto max-w-sm rounded-2xl border border-kc-border bg-kc-surface p-5 text-kc-text shadow-premium lg:bottom-6 lg:right-6 lg:left-auto lg:mx-0"
            role="dialog"
            :aria-label="t('pages.messagerie.calls.dialog')"
            aria-live="assertive"
        >
            <div class="flex items-center gap-4">
                <div class="relative">
                    <img v-if="photo" :src="photo" :alt="nom" class="h-14 w-14 rounded-full object-cover" />
                    <KcAvatar v-else :name="nom || '?'" size="lg" />
                    <span v-if="appel.phase === 'entrant' || appel.phase === 'sortant'" class="absolute inset-0 animate-ping rounded-full ring-2 ring-kc-accent" aria-hidden="true" />
                </div>
                <div class="min-w-0">
                    <p class="truncate text-lg font-semibold">{{ nom }}</p>
                    <p class="tabular text-sm text-kc-text-muted" role="status">{{ statut }}</p>
                </div>
            </div>

            <div class="mt-5 flex items-center justify-center gap-4">
                <template v-if="appel.phase === 'entrant'">
                    <button type="button" class="flex h-14 w-14 items-center justify-center rounded-full bg-kc-danger-solid text-white" :aria-label="t('pages.messagerie.calls.decline')" @click="refuser"><PhoneOff class="h-6 w-6" aria-hidden="true" /></button>
                    <button type="button" class="flex h-14 w-14 items-center justify-center rounded-full bg-kc-success text-white" :aria-label="t('pages.messagerie.calls.accept')" @click="accepter"><Phone class="h-6 w-6" aria-hidden="true" /></button>
                </template>
                <template v-else-if="appel.phase !== 'fin'">
                    <button
                        type="button"
                        class="flex h-12 w-12 items-center justify-center rounded-full"
                        :class="appel.muet ? 'bg-kc-inverse text-kc-inverse-text' : 'bg-kc-surface-4 text-kc-text'"
                        :aria-label="appel.muet ? t('pages.messagerie.calls.unmute') : t('pages.messagerie.calls.mute')"
                        :aria-pressed="appel.muet"
                        @click="basculerMicro"
                    >
                        <MicOff v-if="appel.muet" class="h-5 w-5" aria-hidden="true" />
                        <Mic v-else class="h-5 w-5" aria-hidden="true" />
                    </button>
                    <button type="button" class="flex h-14 w-14 items-center justify-center rounded-full bg-kc-danger-solid text-white" :aria-label="t('pages.messagerie.calls.hang_up')" @click="raccrocher"><PhoneOff class="h-6 w-6" aria-hidden="true" /></button>
                </template>
            </div>
        </div>
    </Transition>
</template>
