<script setup>
import { Clock, Scissors } from 'lucide-vue-next';
import { computed } from 'vue';
import { formatCurrency } from '@/utils/currency';
import { t } from '@/utils/i18n';
import KcBadge from '@/Components/KcBadge.vue';

/**
 * Carte d'une prestation : illustration, description, prix, lieu et duree.
 *
 * Source unique de presentation d'une prestation : elle est utilisee sur la
 * page d'accueil, la fiche publique du professionnel et son apercu prive.
 */
const props = defineProps({
    nom: { type: String, required: true },
    description: { type: String, default: '' },
    image: { type: String, default: null },
    prix: { type: [Number, String], default: 0 },
    duree: { type: [Number, String], default: '' },
    lieu: { type: String, default: 'salon' },
    prestataire: { type: String, default: '' },
});

const prixFormate = computed(() => formatCurrency(props.prix));

const dureeLabel = computed(() => {
    if (props.duree === '' || props.duree === null) {
        return '';
    }

    return typeof props.duree === 'number' ? `${props.duree} min` : String(props.duree);
});

const lieuLabel = computed(() =>
    props.lieu === 'domicile' ? t('libelles.a_domicile') : t('libelles.au_salon')
);

const illustrationAlt = computed(() => t('prestations.illustration_alt', { name: props.nom }));
</script>

<template>
    <article class="flex h-full flex-col overflow-hidden rounded-lg border border-kc-border bg-kc-surface shadow-sm">
        <div class="relative aspect-[16/10] w-full overflow-hidden bg-kc-surface-3">
            <img
                v-if="image"
                :src="image"
                :alt="illustrationAlt"
                class="h-full w-full object-cover"
                loading="lazy"
            />
            <div v-else class="flex h-full items-center justify-center text-kc-text-faint">
                <Scissors class="h-8 w-8" aria-hidden="true" />
            </div>
        </div>

        <div class="flex flex-1 flex-col p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <h3 class="font-black leading-tight text-kc-text">{{ nom }}</h3>
                <KcBadge :variant="lieu === 'domicile' ? 'amber' : 'rose'">
                    {{ lieuLabel }}
                </KcBadge>
            </div>

            <p v-if="description" class="mt-2 line-clamp-3 text-sm leading-6 text-kc-text-muted">
                {{ description }}
            </p>

            <p v-if="prestataire" class="mt-2 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                {{ prestataire }}
            </p>

            <div class="mt-auto flex items-center justify-between gap-3 border-t border-kc-border-soft pt-4">
                <span class="text-sm font-black text-kc-text">{{ prixFormate }}</span>
                <span v-if="dureeLabel" class="inline-flex items-center gap-1.5 text-xs font-medium text-kc-text-subtle">
                    <Clock class="h-3.5 w-3.5" aria-hidden="true" />
                    {{ dureeLabel }}
                </span>
            </div>
        </div>
    </article>
</template>
