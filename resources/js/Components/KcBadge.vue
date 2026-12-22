<script setup>
import { computed } from 'vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'neutral',
        validator: (value) => ['neutral', 'rose', 'amber', 'emerald', 'stone', 'dark', 'info', 'gold'].includes(value),
    },
    dot: {
        type: Boolean,
        default: false,
    },
});

const variantClasses = {
    neutral: 'bg-kc-surface-3 text-kc-text-body',
    rose: 'bg-kc-danger-soft text-kc-danger-strong',
    amber: 'bg-kc-warning-soft text-kc-warning-strong',
    emerald: 'bg-kc-success-soft text-kc-success-strong',
    stone: 'bg-kc-surface-3 text-kc-text-muted',
    dark: 'bg-kc-inverse text-kc-inverse-text',
    info: 'bg-kc-info-soft text-kc-info-strong',
    gold: 'bg-kc-accent-soft text-kc-accent-strong',
};

const dotClasses = {
    neutral: 'bg-kc-text-faint',
    rose: 'bg-kc-danger',
    amber: 'bg-kc-warning',
    emerald: 'bg-kc-success',
    stone: 'bg-kc-text-subtle',
    dark: 'bg-kc-accent',
    info: 'bg-kc-info',
    gold: 'bg-kc-accent',
};

const classes = computed(() => [
    'inline-flex items-center gap-1.5 whitespace-nowrap rounded-md px-2 py-0.5 text-2xs font-medium leading-5',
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
