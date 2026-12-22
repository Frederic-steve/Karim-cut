<script setup>
import { computed } from 'vue';
import { formatCurrency } from '@/utils/currency';
import { t } from '@/utils/i18n';
import KcMedia from '@/Components/KcMedia.vue';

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
    /** Categorie de la prestation (spec §6). */
    categorie: { type: String, default: null },
    /** Variantes proposees pour la prestation (spec §7). */
    variantes: { type: Array, default: () => [] },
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

/** Ligne de details : categorie, lieu et duree, sans pastille. */
const details = computed(() => [props.categorie, lieuLabel.value, dureeLabel.value].filter(Boolean).join(' · '));

const illustrationAlt = computed(() => t('prestations.illustration_alt', { name: props.nom }));
</script>

<template>
    <article class="flex h-full flex-col overflow-hidden rounded-xl border border-kc-border bg-kc-surface">
        <KcMedia :src="image" :alt="illustrationAlt" :class="image ? 'aspect-[4/3]' : 'aspect-[5/2] sm:aspect-[4/3]'" />

        <div class="flex flex-1 flex-col p-4 sm:p-5">
            <div class="flex items-baseline justify-between gap-4">
                <h3 class="min-w-0 text-base font-semibold leading-snug text-kc-text">{{ nom }}</h3>
                <p class="tabular shrink-0 whitespace-nowrap text-base font-semibold text-kc-text">{{ prixFormate }}</p>
            </div>

            <p class="mt-1 text-sm text-kc-text-subtle">{{ details }}</p>
            <p v-if="prestataire" class="mt-0.5 text-sm font-medium text-kc-text-body">{{ prestataire }}</p>

            <p v-if="description" class="mt-3 line-clamp-3 text-sm leading-6 text-kc-text-muted">
                {{ description }}
            </p>

            <!-- Variantes proposees (spec §7) : prix et duree propres. -->
            <div v-if="variantes.length" class="mt-4 border-t border-kc-border pt-3">
                <p class="text-sm font-medium text-kc-text-muted">{{ t('prestations.variants_label') }}</p>
                <ul class="mt-1.5 space-y-1.5">
                    <li
                        v-for="variante in variantes"
                        :key="variante.id"
                        class="flex flex-wrap items-baseline justify-between gap-x-3 text-sm"
                    >
                        <span class="text-kc-text-body">{{ variante.nom }}</span>
                        <span class="tabular text-kc-text-subtle">{{ t('prestations.variant_price', { prix: formatCurrency(variante.prix), duree: variante.duree }) }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </article>
</template>
