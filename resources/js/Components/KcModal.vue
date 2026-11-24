<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { X } from 'lucide-vue-next';
import { t } from '@/utils/i18n';

/**
 * Modale accessible.
 *
 * Remplace les confirmations inline (bandeau d'alerte dans la page) par une
 * vraie boite de dialogue : le geste destructif est ainsi explicite et
 * l'utilisateur peut annuler.
 *
 * Comportement :
 *  - fermeture par Echap, par le bouton de fermeture ou par le fond ;
 *  - verrouillage du defilement de l'arriere-plan ;
 *  - focus deplace dans la modale a l'ouverture, puis rendu a l'element
 *    declencheur a la fermeture ;
 *  - `role="dialog"` + `aria-modal="true"` + `aria-labelledby`.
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
    description: {
        type: String,
        default: null,
    },
    /** Largeur maximale du panneau. */
    size: {
        type: String,
        default: 'md',
        validator: (value) => ['sm', 'md', 'lg', 'xl'].includes(value),
    },
    /** Rend le bouton de fermeture invisible (modale bloquante). */
    hideClose: {
        type: Boolean,
        default: false,
    },
    /**
     * Identifiant de l'element qui recoit le focus a l'ouverture.
     *
     * Par defaut, le bouton de fermeture est focus (comportement standard
     * d'une boite de dialogue). Certains flux demandent une autre cible,
     * par exemple un champ de mot de passe a saisir immediatement.
     */
    initialFocus: {
        type: String,
        default: null,
    },
});

const emit = defineEmits(['close']);

const panel = ref(null);
const closeButton = ref(null);
const titleId = computed(() => 'kc-modal-title');
const descriptionId = computed(() => 'kc-modal-description');

const sizeClasses = {
    sm: 'sm:max-w-sm',
    md: 'sm:max-w-md',
    lg: 'sm:max-w-lg',
    xl: 'sm:max-w-2xl',
};

let lastFocused = null;

function close() {
    emit('close');
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        event.preventDefault();

        close();

        return;
    }

    if (event.key !== 'Tab') {
        return;
    }

    const focusables = panel.value?.querySelectorAll(
        'a[href], button:not([disabled]), textarea, input:not([type="hidden"]), select, [tabindex]:not([tabindex="-1"])',
    );

    if (! focusables || focusables.length === 0) {
        return;
    }

    const first = focusables[0];
    const last = focusables[focusables.length - 1];

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();

        last.focus();
    } else if (! event.shiftKey && document.activeElement === last) {
        event.preventDefault();

        first.focus();
    }
}

watch(
    () => props.open,
    async (isOpen) => {
        if (typeof document === 'undefined') {
            return;
        }

        document.body.classList.toggle('overflow-hidden', isOpen);

        if (isOpen) {
            lastFocused = document.activeElement;

            document.addEventListener('keydown', onKeydown);

            await nextTick();

            const target = props.initialFocus
                ? document.getElementById(props.initialFocus)
                : null;

            (target ?? closeButton.value ?? panel.value)?.focus();
        } else {
            document.removeEventListener('keydown', onKeydown);

            if (lastFocused && typeof lastFocused.focus === 'function') {
                lastFocused.focus();
            }

            lastFocused = null;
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
            enter-active-class="transition-opacity duration-base ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-fast ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="open" class="fixed inset-0 z-modal overflow-y-auto">
                <div class="flex min-h-full items-center justify-center p-4">
                    <div
                        class="fixed inset-0 bg-stone-950/55 backdrop-blur-sm"
                        aria-hidden="true"
                        @click="close"
                    />

                    <div
                        ref="panel"
                        class="relative w-full overflow-hidden rounded-xl border border-kc-border bg-kc-surface shadow-premium"
                        :class="sizeClasses[size] ?? sizeClasses.md"
                        role="dialog"
                        aria-modal="true"
                        :aria-labelledby="title || $slots.title ? titleId : undefined"
                        :aria-describedby="description ? descriptionId : undefined"
                    >
                        <div v-if="title || $slots.title" class="flex items-start justify-between gap-4 border-b border-kc-border px-5 py-4">
                            <h2 :id="titleId" class="text-base font-black leading-tight text-kc-text">
                                <slot name="title">{{ title }}</slot>
                            </h2>

                            <button
                                v-if="! hideClose"
                                ref="closeButton"
                                type="button"
                                class="-m-1 rounded-lg p-1.5 text-kc-text-subtle transition hover:bg-kc-surface-3 hover:text-kc-text focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
                                :aria-label="t('common.close')"
                                @click="close"
                            >
                                <X class="h-5 w-5" aria-hidden="true" />
                            </button>
                        </div>

                        <div v-if="description" :id="descriptionId" class="border-b border-kc-border px-5 py-4">
                            <p class="text-sm leading-6 text-kc-text-muted">{{ description }}</p>
                        </div>

                        <div class="px-5 py-5">
                            <slot />
                        </div>

                        <div v-if="$slots.footer" class="flex flex-wrap items-center justify-end gap-3 border-t border-kc-border bg-kc-surface-2 px-5 py-4">
                            <slot name="footer" />
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
