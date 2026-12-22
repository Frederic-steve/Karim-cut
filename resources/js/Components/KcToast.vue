<script setup>
import { CheckCircle2, CircleAlert, Info, TriangleAlert, X } from 'lucide-vue-next';
import { computed } from 'vue';
import { t } from '@/utils/i18n';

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
    dismissible: {
        type: Boolean,
        default: true,
    },
});

defineEmits(['close']);

const icons = {
    info: Info,
    success: CheckCircle2,
    warning: TriangleAlert,
    error: CircleAlert,
};

const toneClasses = {
    info: 'border-kc-border bg-kc-surface text-kc-text',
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

const icon = computed(() => icons[props.variant] ?? Info);
</script>

<template>
    <div
        class="pointer-events-auto flex w-full items-start gap-3 rounded-lg border p-4 shadow-floating animate-scale-in"
        :class="toneClasses[variant] ?? toneClasses.info"
        role="status"
        aria-live="polite"
    >
        <component :is="icon" class="mt-0.5 h-5 w-5 shrink-0" :class="iconClasses[variant]" aria-hidden="true" />

        <div class="min-w-0 flex-1">
            <p v-if="title" class="text-sm font-medium">{{ title }}</p>
            <p class="text-sm leading-6"><slot /></p>
        </div>

        <button
            v-if="dismissible"
            type="button"
            class="-m-1 rounded p-1 text-current opacity-60 transition hover:opacity-100 focus-visible:opacity-100"
            :aria-label="t('toast.close')"
            @click="$emit('close')"
        >
            <X class="h-4 w-4" aria-hidden="true" />
        </button>
    </div>
</template>
