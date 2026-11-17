<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
        default: false,
    },
});

const classes = computed(() =>
    props.active
        ? 'block w-full border-l-4 border-rose-600 bg-rose-50 px-4 py-2.5 text-start text-sm font-bold text-rose-700 transition duration-150 ease-out focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/20'
        : 'block w-full border-l-4 border-transparent px-4 py-2.5 text-start text-sm font-semibold text-stone-600 transition duration-150 ease-out hover:border-stone-200 hover:bg-stone-50 hover:text-stone-900 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/20',
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>
