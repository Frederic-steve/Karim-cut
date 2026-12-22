<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Check, Monitor, Moon, Sun } from 'lucide-vue-next';
import {
    THEME_DARK,
    THEME_LIGHT,
    THEME_SYSTEM,
    setThemePreference,
    theme,
    themePreference,
} from '@/utils/theme';
import { t } from '@/utils/i18n';

/**
 * Selecteur de theme (clair / sombre / systeme).
 *
 * Un bouton ouvre un menu de trois options. La preference choisie est
 * memorisee dans le navigateur (`kc-theme`) ; en mode `systeme`, la
 * preference du systeme d'exploitation est suivie en direct.
 */
const open = ref(false);
const root = ref(null);
const trigger = ref(null);

const options = [
    { value: THEME_LIGHT, label: 'theme.light', icon: Sun },
    { value: THEME_DARK, label: 'theme.dark', icon: Moon },
    { value: THEME_SYSTEM, label: 'theme.system', icon: Monitor },
];

const current = computed(() => themePreference.value);

const currentOption = computed(
    () => options.find((option) => option.value === current.value) ?? options[2],
);

const CurrentIcon = computed(() => currentOption.value.icon);

const currentLabel = computed(() => t(currentOption.value.label));

const label = computed(() => `${t('theme.label')} : ${currentLabel.value}`);

function toggle() {
    open.value = !open.value;
}

function close() {
    open.value = false;
}

function choose(value) {
    setThemePreference(value);
    close();
    trigger.value?.focus();
}

function onDocumentClick(event) {
    if (root.value && !root.value.contains(event.target)) {
        close();
    }
}

function onKeydown(event) {
    if (event.key === 'Escape' && open.value) {
        close();
        trigger.value?.focus();
    }
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="root" class="relative">
        <button
            ref="trigger"
            type="button"
            class="kc-icon-button"
            :aria-expanded="open"
            aria-haspopup="true"
            :aria-label="label"
            :title="label"
            @click="toggle"
        >
            <component :is="CurrentIcon" class="h-4 w-4 shrink-0" aria-hidden="true" />
        </button>

        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="translate-y-1 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="translate-y-0 opacity-100"
            leave-to-class="translate-y-1 opacity-0"
        >
            <div
                v-if="open"
                class="kc-popover w-48 p-1.5"
                role="menu"
                :aria-label="label"
            >
                <button
                    v-for="option in options"
                    :key="option.value"
                    type="button"
                    role="menuitemradio"
                    :aria-checked="current === option.value ? 'true' : 'false'"
                    class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm font-semibold transition"
                    :class="current === option.value
                        ? 'bg-kc-accent-soft text-kc-accent-strong'
                        : 'text-kc-text-body hover:bg-kc-surface-2 hover:text-kc-text'"
                    @click="choose(option.value)"
                >
                    <component :is="option.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                    <span class="flex-1">{{ t(option.label) }}</span>
                    <Check
                        v-if="current === option.value"
                        class="h-4 w-4 shrink-0"
                        aria-hidden="true"
                    />
                </button>
            </div>
        </Transition>
    </div>
</template>
