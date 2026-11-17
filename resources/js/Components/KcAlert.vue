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
    info: 'border-stone-200 bg-stone-50 text-stone-800',
    success: 'border-emerald-200 bg-emerald-50 text-emerald-900',
    warning: 'border-amber-200 bg-amber-50 text-amber-900',
    error: 'border-rose-200 bg-rose-50 text-rose-900',
};

const iconClasses = {
    info: 'text-stone-500',
    success: 'text-emerald-700',
    warning: 'text-amber-700',
    error: 'text-rose-700',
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
            <p v-if="title" class="font-bold">{{ title }}</p>
            <div :class="title ? 'mt-1' : ''">
                <slot />
            </div>
        </div>
    </div>
</template>
