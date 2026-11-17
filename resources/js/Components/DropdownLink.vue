<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    href: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <Link
        :href="href"
        class="block w-full px-4 py-2.5 text-start text-sm leading-6 font-medium text-stone-700 transition duration-150 ease-out hover:bg-stone-50 hover:text-stone-900 focus:bg-stone-50 focus:text-stone-900 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/20"
    >
        <slot />
    </Link>
</template>
