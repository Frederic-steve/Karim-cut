<script setup>
import { computed } from 'vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'neutral',
        validator: (value) => ['neutral', 'rose', 'amber', 'emerald', 'stone', 'dark'].includes(value),
    },
    dot: {
        type: Boolean,
        default: false,
    },
});

const variantClasses = {
    neutral: 'border-kc-border bg-kc-surface-2 text-kc-text-body',
    rose: 'border-kc-danger-border bg-kc-danger-soft text-kc-danger-strong',
    amber: 'border-kc-warning-border bg-kc-warning-soft text-kc-warning',
    emerald: 'border-kc-success-border bg-kc-success-soft text-kc-success',
    stone: 'border-kc-border-strong bg-kc-surface text-kc-text-muted',
    dark: 'border-kc-inverse bg-kc-inverse text-kc-inverse-text',
};

const dotClasses = {
    neutral: 'bg-kc-text-faint',
    rose: 'bg-kc-danger',
    amber: 'bg-kc-warning',
    emerald: 'bg-kc-success',
    stone: 'bg-kc-text-subtle',
    dark: 'bg-kc-accent',
};

const classes = computed(() => [
    'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.1em]',
    variantClasses[props.variant] ?? variantClasses.neutral,
]);
</script>

<template>
    <span :class="classes">
        <span
            v-if="dot"
            class="h-1.5 w-1.5 rounded-full"
            :class="dotClasses[variant] ?? dotClasses.neutral"
            aria-hidden="true"
        ></span>
        <slot />
    </span>
</template>
