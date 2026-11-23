<script setup>
import { Link } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'primary',
        validator: (value) => ['primary', 'dark', 'outline', 'ghost', 'danger'].includes(value),
    },
    size: {
        type: String,
        default: 'md',
        validator: (value) => ['sm', 'md', 'lg'].includes(value),
    },
    type: {
        type: String,
        default: 'button',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    loading: {
        type: Boolean,
        default: false,
    },
    href: {
        type: String,
        default: null,
    },
});

const variantClasses = {
    primary:
        'bg-gradient-to-r from-amber-400 to-kc-accent text-kc-accent-contrast shadow-lg shadow-amber-950/10 hover:brightness-105 focus-visible:ring-4 focus-visible:ring-kc-focus/30',
    dark: 'bg-kc-inverse text-kc-inverse-text shadow-sm hover:bg-kc-inverse-hover focus-visible:ring-4 focus-visible:ring-kc-focus/20',
    outline:
        'border border-kc-border-strong bg-kc-surface text-kc-text-body shadow-sm hover:bg-kc-surface-2 focus-visible:ring-4 focus-visible:ring-kc-focus/20',
    ghost: 'bg-transparent text-kc-text-body hover:bg-kc-surface-3 focus-visible:ring-4 focus-visible:ring-kc-focus/20',
    danger: 'bg-kc-danger text-white shadow-sm hover:bg-kc-danger-strong focus-visible:ring-4 focus-visible:ring-kc-focus/30',
};

const sizeClasses = {
    sm: 'min-h-9 gap-1.5 px-3 py-2 text-xs',
    md: 'min-h-11 gap-2 px-4 py-2.5 text-sm',
    lg: 'min-h-12 gap-2.5 px-5 py-3 text-sm',
};

const classes = computed(() => [
    'inline-flex items-center justify-center rounded-lg font-bold transition duration-150 ease-out',
    'focus:outline-none disabled:opacity-60 disabled:pointer-events-none',
    variantClasses[props.variant] ?? variantClasses.primary,
    sizeClasses[props.size] ?? sizeClasses.md,
]);

const isDisabled = computed(() => props.disabled || props.loading);
const isLink = computed(() => Boolean(props.href));

function handleClick(event) {
    if (isDisabled.value) {
        event.preventDefault();
        event.stopPropagation();
    }
}
</script>

<template>
    <Link
        v-if="isLink"
        :href="href"
        :class="[classes, isDisabled ? 'pointer-events-none opacity-60' : '']"
        :aria-disabled="isDisabled ? 'true' : undefined"
        :tabindex="isDisabled ? -1 : undefined"
        @click="handleClick"
    >
        <Loader2 v-if="loading" class="h-4 w-4 animate-spin" aria-hidden="true" />
        <slot />
    </Link>

    <button
        v-else
        :type="type"
        :disabled="isDisabled"
        :class="classes"
        @click="handleClick"
    >
        <Loader2 v-if="loading" class="h-4 w-4 animate-spin" aria-hidden="true" />
        <slot />
    </button>
</template>
