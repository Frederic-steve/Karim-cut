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
    neutral: 'border-stone-200 bg-stone-50 text-stone-700',
    rose: 'border-rose-200 bg-rose-50 text-rose-700',
    amber: 'border-amber-200 bg-amber-50 text-amber-700',
    emerald: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    stone: 'border-stone-300 bg-white text-stone-600',
    dark: 'border-stone-950 bg-stone-950 text-white',
};

const dotClasses = {
    neutral: 'bg-stone-400',
    rose: 'bg-rose-600',
    amber: 'bg-amber-500',
    emerald: 'bg-emerald-600',
    stone: 'bg-stone-500',
    dark: 'bg-amber-400',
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
