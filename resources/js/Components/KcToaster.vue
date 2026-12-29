<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import KcToast from './KcToast.vue';
import { dismissToast, pauseToast, pushToast, resumeToast, toasterState } from '@/utils/toaster';

/**
 * Zone de notifications ephemeres, en haut a droite, sous la barre superieure.
 *
 * Lit les messages partages par le middleware Inertia (flash.success /
 * flash.error) et affiche aussi les notifications poussees par les pages via
 * `pushToast()`.
 */
const page = usePage();
const state = toasterState();

const messages = computed(() => state.messages);

const flash = computed(() => page.props.flash ?? {});

watch(
    flash,
    (value) => {
        if (value?.success) {
            pushToast('success', value.success);
        }

        if (value?.error) {
            pushToast('error', value.error);
        }
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <div
        class="pointer-events-none fixed inset-x-0 top-16 z-toast flex flex-col items-stretch gap-3 px-3 pt-3 sm:inset-x-auto sm:right-0 sm:w-[26rem] sm:px-6 sm:pt-4"
        aria-live="polite"
        aria-atomic="false"
    >
        <TransitionGroup
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-x-6 opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="translate-x-6 opacity-0"
            move-class="transition-transform duration-200"
        >
            <KcToast
                v-for="message in messages"
                :key="message.id"
                :variant="message.variant"
                @close="dismissToast(message.id)"
                @mouseenter="pauseToast(message.id)"
                @mouseleave="resumeToast(message.id)"
                @focusin="pauseToast(message.id)"
                @focusout="resumeToast(message.id)"
            >
                {{ message.text }}
            </KcToast>
        </TransitionGroup>
    </div>
</template>
