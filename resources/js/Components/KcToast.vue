<script setup>
import { CheckCircle2, CircleAlert, Info, TriangleAlert, X } from 'lucide-vue-next';
import { computed } from 'vue';
import { t } from '@/utils/i18n';

/**
 * Notification ephemere : carte pleine, lisere de couleur, titre et message.
 *
 * Le titre par defaut suit la variante (« Succes », « Erreur »...) : le
 * message reste lisible d'un coup d'oeil, meme sans lire tout le texte.
 */
const props = defineProps({
    variant: {
        type: String,
        default: 'info',
        validator: (value) => ['info', 'success', 'warning', 'error'].includes(value),
    },
    title: {
        type: String,
        default: null,
    },
    dismissible: {
        type: Boolean,
        default: true,
    },
});

defineEmits(['close']);

const icons = {
    info: Info,
    success: CheckCircle2,
    warning: TriangleAlert,
    error: CircleAlert,
};

const barClasses = {
    info: 'bg-kc-info',
    success: 'bg-kc-success',
    warning: 'bg-kc-warning',
    error: 'bg-kc-danger',
};

const iconClasses = {
    info: 'bg-kc-info-soft text-kc-info',
    success: 'bg-kc-success-soft text-kc-success',
    warning: 'bg-kc-warning-soft text-kc-warning',
    error: 'bg-kc-danger-soft text-kc-danger',
};

const icon = computed(() => icons[props.variant] ?? Info);
const titre = computed(() => props.title ?? t(`toast.titles.${props.variant}`));
</script>

<template>
    <div
        class="pointer-events-auto relative flex w-full items-start gap-3 overflow-hidden rounded-xl border border-kc-border bg-kc-surface py-3.5 pl-5 pr-3 shadow-floating"
        :role="variant === 'error' ? 'alert' : 'status'"
    >
        <span class="absolute inset-y-0 left-0 w-1" :class="barClasses[variant] ?? barClasses.info" aria-hidden="true" />

        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full" :class="iconClasses[variant] ?? iconClasses.info">
            <component :is="icon" class="h-[1.125rem] w-[1.125rem]" aria-hidden="true" />
        </span>

        <div class="min-w-0 flex-1 pt-0.5">
            <p class="text-sm font-semibold text-kc-text">{{ titre }}</p>
            <p class="mt-0.5 text-sm leading-6 text-kc-text-body"><slot /></p>
        </div>

        <button
            v-if="dismissible"
            type="button"
            class="kc-icon-button -mr-1 -mt-1 h-8 min-w-8 px-1.5"
            :aria-label="t('toast.close')"
            @click="$emit('close')"
        >
            <X class="h-4 w-4" aria-hidden="true" />
        </button>
    </div>
</template>
