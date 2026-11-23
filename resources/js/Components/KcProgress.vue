<script setup>
import { computed } from 'vue';
import { t } from '@/utils/i18n';

/**
 * Barre de progression.
 *
 * Utilisee pour les etapes d'un parcours (reservation) ou un niveau
 * d'avancement (abonnement, commission).
 */
const props = defineProps({
    value: {
        type: Number,
        default: 0,
    },
    max: {
        type: Number,
        default: 100,
    },
    label: {
        type: String,
        default: null,
    },
    tone: {
        type: String,
        default: 'brand',
        validator: (value) => ['brand', 'success', 'warning', 'neutral'].includes(value),
    },
});

const percent = computed(() => {
    if (props.max <= 0) {
        return 0;
    }

    return Math.min(100, Math.max(0, Math.round((props.value / props.max) * 100)));
});

const toneClasses = {
    brand: 'bg-gradient-to-r from-kc-accent-strong to-kc-accent',
    success: 'bg-kc-success',
    warning: 'bg-kc-warning',
    neutral: 'bg-kc-text-faint',
};
</script>

<template>
    <div>
        <div v-if="label" class="mb-2 flex items-center justify-between gap-3">
            <p class="text-xs font-bold text-kc-text-body">{{ label }}</p>
            <p class="text-xs font-bold text-kc-text">{{ percent }} %</p>
        </div>

        <div
            class="h-2 w-full overflow-hidden rounded-full bg-kc-surface-4"
            role="progressbar"
            :aria-valuenow="percent"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-label="label ?? t('progress.label')"
        >
            <div
                class="h-full rounded-full transition-[width] duration-slow ease-brand"
                :class="toneClasses[tone] ?? toneClasses.brand"
                :style="{ width: `${percent}%` }"
            />
        </div>
    </div>
</template>
