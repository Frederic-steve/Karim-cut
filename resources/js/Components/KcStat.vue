<script setup>
import { computed } from 'vue';

/**
 * Tuile d'indicateur (KPI).
 *
 * Remplace les tuiles reconstruites a la main dans les quatre tableaux de bord.
 */
const props = defineProps({
    label: {
        type: String,
        required: true,
    },
    value: {
        type: [String, Number],
        required: true,
    },
    hint: {
        type: String,
        default: null,
    },
    trend: {
        type: String,
        default: null,
    },
    tone: {
        type: String,
        default: 'neutral',
        validator: (value) => ['neutral', 'brand', 'success', 'warning', 'danger'].includes(value),
    },
});

const valueClasses = {
    neutral: 'text-kc-text',
    brand: 'text-kc-accent-strong',
    success: 'text-kc-success',
    warning: 'text-kc-warning',
    danger: 'text-kc-danger',
};

const iconClasses = {
    neutral: 'bg-kc-surface-3 text-kc-text-muted',
    brand: 'bg-kc-accent-soft text-kc-accent',
    success: 'bg-kc-success-soft text-kc-success',
    warning: 'bg-kc-warning-soft text-kc-warning',
    danger: 'bg-kc-danger-soft text-kc-danger',
};

const trendClasses = computed(() => {
    if (! props.trend) {
        return null;
    }

    return props.trend.trim().startsWith('-')
        ? 'text-kc-accent'
        : 'text-kc-success';
});
</script>

<template>
    <div class="group rounded-lg border border-kc-border bg-kc-surface p-5 shadow-card transition duration-base ease-out hover:-translate-y-0.5 hover:shadow-floating">
        <div class="flex items-start justify-between gap-3">
            <p class="kc-label">{{ label }}</p>

            <span
                v-if="$slots.icon"
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition duration-base"
                :class="iconClasses[tone]"
            >
                <slot name="icon" />
            </span>
        </div>

        <p class="mt-3 font-display text-3xl font-semibold leading-none tracking-tight" :class="valueClasses[tone]">
            {{ value }}
        </p>

        <p v-if="hint || trend" class="mt-2 flex items-center gap-2 text-xs text-kc-text-subtle">
            <span v-if="trend" class="font-bold" :class="trendClasses">{{ trend }}</span>
            <span v-if="hint">{{ hint }}</span>
        </p>
    </div>
</template>
