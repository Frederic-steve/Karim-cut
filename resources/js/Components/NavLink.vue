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
        ? 'inline-flex items-center border-b-2 border-rose-600 px-1 pt-1 text-sm font-bold leading-5 text-stone-900 transition duration-150 ease-out focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/20'
        : 'inline-flex items-center border-b-2 border-transparent px-1 pt-1 text-sm font-semibold leading-5 text-stone-600 transition duration-150 ease-out hover:border-stone-300 hover:text-stone-900 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/20',
);
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>
