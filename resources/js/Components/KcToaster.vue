<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import KcToast from './KcToast.vue';
import { dismissToast, pushToast, toasterState } from '@/utils/toaster';

/**
 * Zone de notifications ephemeres.
 *
 * Lit les messages partages par le middleware Inertia (flash.success /
 * flash.error) et affiche aussi les notifications poussees par les pages via
 * `pushToast()`. Ce composant remplace les blocs de messages dupliquees dans
 * chaque page.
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

function dismiss(id) {
    dismissToast(id);
}
</script>

<template>
    <div
        class="pointer-events-none fixed inset-x-0 bottom-16 lg:bottom-0 z-toast flex flex-col items-center gap-3 p-4 sm:inset-x-auto sm:right-0 sm:items-end sm:p-6"
        aria-live="polite"
        aria-atomic="false"
    >
        <KcToast
            v-for="message in messages"
            :key="message.id"
            :variant="message.variant"
            class="sm:max-w-sm"
            @close="dismiss(message.id)"
        >
            {{ message.text }}
        </KcToast>
    </div>
</template>
