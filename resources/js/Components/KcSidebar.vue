<script setup>
import { Link } from '@inertiajs/vue3';
import { computed, inject } from 'vue';
import { PanelLeftClose, PanelLeftOpen } from 'lucide-vue-next';
import { t } from '@/utils/i18n';

/**
 * Barre laterale de navigation (espace connecte).
 *
 * - Indicateur d'element actif (barre d'accent + fond accentue).
 * - Version reduite (icones seules) : l'etat est detenu par le gabarit et
 *   memorise dans le navigateur, il survit donc aux rechargements.
 * - Au-dessous de `lg`, la barre laisse la place au tiroir de navigation
 *   mobile, qui reprend la meme liste.
 */
const props = defineProps({
    items: {
        type: Array,
        default: () => [],
    },
    /** Libelle de l'espace, affiche sous le logo. */
    spaceLabel: {
        type: String,
        default: null,
    },
    /** Version reduite (icones seules). */
    collapsed: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:collapsed', 'navigate']);

const ziggyRoute = inject('route', null);

/**
 * L'element de navigation est actif si l'URL courante correspond a l'une
 * des routes declarees dans `active` (la route elle-meme ou ses enfants).
 */
function isActive(item) {
    if (typeof ziggyRoute !== 'function') {
        return false;
    }

    const router = ziggyRoute();

    if (! router || typeof router.current !== 'function') {
        return false;
    }

    return item.active.some((pattern) => router.current(pattern));
}

const toggleLabel = computed(() => (props.collapsed ? t('nav.expand') : t('nav.collapse')));
const toggleShortLabel = computed(() => (props.collapsed ? t('nav.expand_short') : t('nav.collapse_short')));

function toggle() {
    emit('update:collapsed', ! props.collapsed);
}

function onNavigate() {
    emit('navigate');
}
</script>

<template>
    <nav
        class="flex h-full flex-col border-r border-kc-border bg-kc-surface"
        :aria-label="t('nav.sidebar')"
    >
        <!-- Espace de l'utilisateur -->
        <div
            class="flex h-16 shrink-0 items-center border-b border-kc-border px-4"
            :class="collapsed ? 'justify-center px-2' : 'gap-3'"
        >
            <span
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-amber-300 to-kc-accent text-sm font-black text-kc-accent-contrast"
                aria-hidden="true"
            >
                K
            </span>

            <span v-if="! collapsed" class="min-w-0 flex-1">
                <span class="block truncate text-sm font-black text-kc-text">KARIM CUT</span>
                <span class="block truncate text-[10px] font-bold uppercase tracking-[0.16em] text-kc-text-subtle">
                    {{ spaceLabel }}
                </span>
            </span>
        </div>

        <!-- Liens -->
        <div class="flex-1 overflow-y-auto px-3 py-4">
            <ul class="space-y-1">
                <li v-for="item in items" :key="item.key">
                    <Link
                        :href="ziggyRoute ? ziggyRoute(item.route) : '#'"
                        class="group relative flex items-center gap-3 rounded-lg py-2.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
                        :class="[
                            collapsed ? 'justify-center px-2' : 'px-3',
                            isActive(item)
                                ? 'bg-kc-accent-soft text-kc-accent-strong'
                                : 'text-kc-text-muted hover:bg-kc-surface-3 hover:text-kc-text',
                        ]"
                        :aria-current="isActive(item) ? 'page' : undefined"
                        :title="collapsed ? t(item.label) : undefined"
                        @click="onNavigate"
                    >
                        <span
                            v-if="isActive(item)"
                            class="absolute inset-y-1 left-0 w-1 rounded-full bg-kc-accent"
                            aria-hidden="true"
                        />

                        <component
                            :is="item.icon"
                            class="h-4 w-4 shrink-0"
                            :class="isActive(item) ? 'text-kc-accent' : 'text-kc-text-faint group-hover:text-kc-text-muted'"
                            aria-hidden="true"
                        />

                        <span v-if="! collapsed" class="truncate">{{ t(item.label) }}</span>
                    </Link>
                </li>
            </ul>
        </div>

        <!-- Bascule de la version reduite -->
        <div class="shrink-0 border-t border-kc-border p-3">
            <button
                type="button"
                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-semibold text-kc-text-subtle transition hover:bg-kc-surface-3 hover:text-kc-text focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
                :class="collapsed ? 'justify-center px-2' : ''"
                :aria-label="toggleLabel"
                :title="toggleLabel"
                :aria-pressed="collapsed"
                @click="toggle"
            >
                <component
                    :is="collapsed ? PanelLeftOpen : PanelLeftClose"
                    class="h-4 w-4 shrink-0"
                    aria-hidden="true"
                />
                <span v-if="! collapsed" class="truncate">{{ toggleShortLabel }}</span>
            </button>
        </div>
    </nav>
</template>
