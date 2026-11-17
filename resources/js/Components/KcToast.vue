<script setup>
import { CheckCircle2, CircleAlert, Info, TriangleAlert, X } from 'lucide-vue-next';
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
    info: 'border-stone-200 bg-white text-stone-900',
    success: 'border-emerald-200 bg-emerald-50 text-emerald-900',
    warning: 'border-amber-200 bg-amber-50 text-amber-900',
    error: 'border-rose-200 bg-rose-50 text-rose-900',
};

const iconClasses = {
    info: 'text-stone-500',
    success: 'text-emerald-600',
    warning: 'text-amber-600',
    error: 'text-rose-600',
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
            <p v-if="title" class="text-sm font-bold">{{ title }}</p>
            <p class="text-sm leading-6"><slot /></p>
        </div>

        <button
            v-if="dismissible"
            type="button"
            class="-m-1 rounded p-1 text-current opacity-60 transition hover:opacity-100 focus-visible:opacity-100"
            aria-label="Fermer la notification"
            @click="$emit('close')"
        >
            <X class="h-4 w-4" aria-hidden="true" />
        </button>
    </div>
</template>
