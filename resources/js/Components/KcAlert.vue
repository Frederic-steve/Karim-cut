<script setup>
import { CircleAlert, CircleCheck, Info, TriangleAlert } from 'lucide-vue-next';
import { computed } from 'vue';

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
});

const variantClasses = {
    info: 'border-kc-border bg-kc-surface-2 text-kc-text-strong',
    success: 'border-kc-success-border bg-kc-success-soft text-kc-success-strong',
    warning: 'border-kc-warning-border bg-kc-warning-soft text-kc-warning-strong',
    error: 'border-kc-danger-border bg-kc-danger-soft text-kc-danger-strong',
};

const iconClasses = {
    info: 'text-kc-text-subtle',
    success: 'text-kc-success',
    warning: 'text-kc-warning',
    error: 'text-kc-danger',
};

const iconComponent = computed(() => {
    return {
        info: Info,
        success: CircleCheck,
        warning: TriangleAlert,
        error: CircleAlert,
    }[props.variant] ?? Info;
});
</script>

<template>
    <div
        class="flex items-start gap-3 rounded-lg border px-4 py-3.5"
        :class="variantClasses[variant] ?? variantClasses.info"
        role="alert"
        :aria-live="variant === 'error' || variant === 'warning' ? 'assertive' : 'polite'"
    >
        <component :is="iconComponent" class="mt-0.5 h-4 w-4 shrink-0" :class="iconClasses[variant]" aria-hidden="true" />

        <div class="min-w-0 flex-1 text-sm leading-6">
            <p v-if="title" class="font-medium">{{ title }}</p>
            <div :class="title ? 'mt-1' : ''">
                <slot />
            </div>
        </div>
    </div>
</template>
