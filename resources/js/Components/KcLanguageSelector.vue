<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Check, ChevronDown, Languages } from 'lucide-vue-next';
import { useForm } from '@inertiajs/vue3';
import { locale, localeName, availableLocales } from '@/utils/i18n';

/**
 * Selecteur de langue (francais / anglais).
 *
 * Le choix est enregistre cote serveur (session) : la langue s'applique
 * immediatement a la page affichee, puis a toutes les pages suivantes.
 * Les donnees saisies par les utilisateurs ne sont jamais traduites.
 *
 * Variante `inverted` : le bouton reste lisible sur une surface toujours
 * sombre (bandeau de l'accueil, pied de page).
 */
const props = defineProps({
    inverted: {
        type: Boolean,
        default: false,
    },
});

const open = ref(false);
const root = ref(null);
const trigger = ref(null);

const form = useForm({
    locale: locale.value,
    redirect_to: '',
});

const options = computed(() => Object.entries(availableLocales.value ?? {}));

const current = computed(() => locale.value);

const triggerClasses = computed(() =>
    props.inverted
        ? 'border-white/40 bg-white/10 text-white hover:bg-white/20'
        : 'border-kc-border-strong bg-kc-surface text-kc-text-muted hover:bg-kc-surface-2 hover:text-kc-text',
);

const label = computed(() => `${localeName(current.value)}`);

function toggle() {
    open.value = !open.value;
}

function close() {
    open.value = false;
}

function choose(code) {
    if (code === current.value) {
        close();
        return;
    }

    form.locale = code;
    form.redirect_to = window.location.pathname + window.location.search;

    form.post(route('locale.update'), {
        preserveScroll: true,
        onSuccess: () => {
            close();
            trigger.value?.focus();
        },
    });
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
            class="inline-flex h-10 items-center gap-1.5 rounded-lg border px-2.5 transition focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
            :class="triggerClasses"
            :aria-expanded="open"
            aria-haspopup="true"
            :aria-label="label"
            :title="label"
            @click="toggle"
        >
            <Languages class="h-4 w-4 shrink-0" aria-hidden="true" />
            <span class="hidden text-xs font-bold uppercase tracking-[0.12em] sm:inline">
                {{ current.toUpperCase() }}
            </span>
            <ChevronDown
                class="hidden h-3.5 w-3.5 shrink-0 transition sm:block"
                :class="open ? 'rotate-180' : ''"
                aria-hidden="true"
            />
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
                class="absolute right-0 z-dropdown mt-2 w-44 overflow-hidden rounded-xl border border-kc-border bg-kc-surface p-1.5 shadow-floating"
                role="menu"
                :aria-label="label"
            >
                <button
                    v-for="[code, name] in options"
                    :key="code"
                    type="button"
                    role="menuitemradio"
                    :aria-checked="current === code ? 'true' : 'false'"
                    class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-kc-focus/40"
                    :class="current === code
                        ? 'bg-kc-accent-soft text-kc-accent-strong'
                        : 'text-kc-text-body hover:bg-kc-surface-2 hover:text-kc-text'"
                    @click="choose(code)"
                >
                    <span class="flex-1">{{ name }}</span>
                    <Check v-if="current === code" class="h-4 w-4 shrink-0" aria-hidden="true" />
                </button>
            </div>
        </Transition>
    </div>
</template>
