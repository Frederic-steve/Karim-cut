<script setup>
import { ref } from 'vue';

/**
 * Infobulle.
 *
 * Affichee au survol et au focus clavier, fermee par Echap. Elle est rendue
 * dans <body> : un conteneur defilant ne peut donc pas la tronquer. Le nom
 * accessible de l'element declencheur reste porte par cet element.
 */
const props = defineProps({
    text: {
        type: String,
        required: true,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const position = ref(null);

function show(event) {
    if (props.disabled) {
        return;
    }

    const box = event.currentTarget.getBoundingClientRect();

    position.value = { left: `${box.right + 10}px`, top: `${box.top + box.height / 2}px` };
}

function hide() {
    position.value = null;
}
</script>

<template>
    <div @mouseenter="show" @mouseleave="hide" @focusin="show" @focusout="hide" @keydown.esc="hide" @click="hide">
        <slot />

        <Teleport to="body">
            <span
                v-if="position"
                class="pointer-events-none fixed z-toast -translate-y-1/2 whitespace-nowrap rounded-md bg-kc-inverse px-2.5 py-1.5 text-2xs font-medium text-kc-inverse-text shadow-floating"
                :style="position"
                aria-hidden="true"
            >
                {{ text }}
            </span>
        </Teleport>
    </div>
</template>
