<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    subtitle: {
        type: String,
        default: 'Cameroun · beauté & style',
    },
    href: {
        type: String,
        default: null,
    },
    inverted: {
        type: Boolean,
        default: false,
    },
    size: {
        type: String,
        default: 'md',
        validator: (value) => ['sm', 'md', 'lg'].includes(value),
    },
});

const badgeClasses = {
    sm: 'h-9 w-9 text-sm',
    md: 'h-10 w-10 text-base',
    lg: 'h-11 w-11 text-lg',
};

const wordmarkClasses = {
    sm: 'text-xs tracking-[0.13em]',
    md: 'text-sm tracking-[0.13em]',
    lg: 'text-base tracking-[0.12em]',
};
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        :href="href ?? undefined"
        class="inline-flex w-fit items-center gap-3 rounded-lg focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30"
    >
        <span
            class="flex shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-amber-400 via-rose-400 to-fuchsia-500 font-black text-white shadow-lg shadow-rose-950/20"
            :class="badgeClasses[size]"
            aria-hidden="true"
        >
            K
        </span>

        <span class="leading-none">
            <span
                class="block font-black"
                :class="[wordmarkClasses[size], inverted ? 'text-white' : 'text-kc-text']"
            >
                KARIM CUT
            </span>
            <span
                v-if="subtitle"
                class="mt-1 block text-[9px] uppercase tracking-[0.2em]"
                :class="inverted ? 'text-white/70' : 'text-kc-text-subtle'"
            >
                {{ subtitle }}
            </span>
        </span>
    </component>
</template>
