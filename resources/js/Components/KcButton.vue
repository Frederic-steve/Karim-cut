<script setup>
import { Link } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'primary',
        validator: (value) => ['primary', 'dark', 'outline', 'ghost', 'danger', 'danger-ghost'].includes(value),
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
    primary: 'bg-kc-accent text-kc-accent-contrast hover:bg-kc-accent-hover',
    dark: 'bg-kc-inverse text-kc-inverse-text hover:bg-kc-inverse-hover',
    outline: 'border border-kc-border-strong bg-kc-surface text-kc-text hover:border-kc-field hover:bg-kc-surface-2',
    ghost: 'bg-transparent text-kc-text-body hover:bg-kc-surface-3 hover:text-kc-text',
    // Action destructive dans une liste : la confirmation porte l'aplat rouge.
    'danger-ghost': 'bg-transparent text-kc-danger hover:bg-kc-danger-soft',
    // Rouge fixe : le texte blanc garde 6,5:1 dans les deux themes.
    danger: 'bg-kc-danger-solid text-white hover:bg-kc-danger-solid-hover',
};

const sizeClasses = {
    sm: 'min-h-9 gap-1.5 px-3 py-1.5 text-sm',
    md: 'min-h-10 gap-2 px-4 py-2 text-sm',
    lg: 'min-h-11 gap-2 px-5 py-2.5 text-sm',
};

const classes = computed(() => [
    'inline-flex items-center justify-center rounded-lg text-center font-semibold transition-[background-color,border-color,color,transform] duration-fast ease-out active:translate-y-px',
    'disabled:pointer-events-none disabled:opacity-55',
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
        :aria-busy="loading ? 'true' : undefined"
        :class="classes"
        @click="handleClick"
    >
        <Loader2 v-if="loading" class="h-4 w-4 animate-spin" aria-hidden="true" />
        <slot />
    </button>
</template>
