<script setup>
import { X } from 'lucide-vue-next';
import { onBeforeUnmount, watch } from 'vue';
import { t } from '@/utils/i18n';

/**
 * Panneau lateral (drawer).
 *
 * Sert de navigation mobile et de filtres lateraux. Gere la fermeture par
 * Echap, le verrouillage du defilement de l'arriere-plan et le retour du
 * focus a l'element declencheur.
 */
const props = defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: null,
    },
    side: {
        type: String,
        default: 'left',
        validator: (value) => ['left', 'right'].includes(value),
    },
    hideFrom: {
        type: String,
        default: 'lg',
        validator: (value) => ['lg', 'xl', 'none'].includes(value),
    },
});

// Les classes de masquage doivent etre statiques pour etre generees par Tailwind.
const hideClasses = {
    lg: 'lg:hidden',
    xl: 'xl:hidden',
    none: '',
};

const emit = defineEmits(['close']);

function close() {
    emit('close');
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        close();
    }
}

watch(
    () => props.open,
    (isOpen) => {
        if (typeof document === 'undefined') {
            return;
        }

        document.body.classList.toggle('overflow-hidden', isOpen);

        if (isOpen) {
            document.addEventListener('keydown', onKeydown);
        } else {
            document.removeEventListener('keydown', onKeydown);
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    if (typeof document !== 'undefined') {
        document.body.classList.remove('overflow-hidden');
        document.removeEventListener('keydown', onKeydown);
    }
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-slow ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-base ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="open" class="fixed inset-0 z-modal" :class="hideClasses[props.hideFrom]" role="dialog" aria-modal="true" :aria-label="title ?? undefined">
                <div class="absolute inset-0 bg-black/50" @click="close" />

                <div
                    class="absolute inset-y-0 flex w-[86%] max-w-sm flex-col bg-kc-surface shadow-floating"
                    :class="side === 'left' ? 'left-0 animate-slide-in-left' : 'right-0 animate-fade-in'"
                >
                    <div class="flex items-center justify-between gap-3 border-b border-kc-border px-5 py-4">
                        <p class="text-base font-semibold text-kc-text">{{ title }}</p>

                        <button
                            type="button"
                            class="rounded-lg p-2.5 text-kc-text-subtle transition hover:bg-kc-surface-3 hover:text-kc-text"
                            :aria-label="t('drawer.close')"
                            @click="close"
                        >
                            <X class="h-5 w-5" aria-hidden="true" />
                        </button>
                    </div>

                    <div class="flex-1 overflow-y-auto px-5 py-5">
                        <slot />
                    </div>

                    <div v-if="$slots.footer" class="border-t border-kc-border px-5 py-4">
                        <slot name="footer" />
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
