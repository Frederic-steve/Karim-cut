<script setup>
import { Link } from '@inertiajs/vue3';
import KcMonogram from '@/Components/KcMonogram.vue';

defineProps({
    subtitle: {
        type: String,
        default: null,
    },
    href: {
        type: String,
        default: null,
    },
    size: {
        type: String,
        default: 'md',
        validator: (value) => ['sm', 'md', 'lg'].includes(value),
    },
    /** Monogramme seul (barre superieure mobile, barre laterale reduite). */
    compact: {
        type: Boolean,
        default: false,
    },
});

const markClasses = {
    sm: 'h-8 w-8',
    md: 'h-9 w-9',
    lg: 'h-10 w-10',
};

const wordmarkClasses = {
    sm: 'text-sm',
    md: 'text-base',
    lg: 'text-lg',
};
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        :href="href ?? undefined"
        :aria-label="href ? 'KARIM CUT' : undefined"
        class="inline-flex w-fit items-center gap-2.5 rounded-lg"
    >
        <KcMonogram :class="markClasses[size]" />

        <span v-if="! compact" class="min-w-0 leading-tight">
            <span class="block whitespace-nowrap font-semibold text-kc-text" :class="wordmarkClasses[size]">
                KARIM CUT
            </span>
            <span v-if="subtitle" class="block truncate text-2xs text-kc-text-subtle">
                {{ subtitle }}
            </span>
        </span>
    </component>
</template>
