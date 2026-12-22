<script setup>
import { Link } from '@inertiajs/vue3';
import { Star } from 'lucide-vue-next';
import { computed } from 'vue';
import KcButton from '@/Components/KcButton.vue';
import KcMedia from '@/Components/KcMedia.vue';
import { formatCurrency } from '@/utils/currency';
import { t } from '@/utils/i18n';
import { noteAffichee, noteNumerique } from '@/utils/note';
import { metierLabel } from '@/utils/statut';

/**
 * Carte d'un professionnel, centree sur sa photo.
 *
 * Source unique de presentation d'un salon : accueil, annuaire, tableau de
 * bord client et favoris. Toute la carte mene a la fiche (lien etendu du
 * titre) ; le bouton « Reserver » reste une cible distincte.
 */
const props = defineProps({
    prestataire: { type: Object, required: true },
    /** Affiche « Reserver » : reserve aux comptes clients. */
    bookable: { type: Boolean, default: false },
    /** Niveau du nom : `h2` quand la liste suit directement le titre de page. */
    headingTag: { type: String, default: 'h3' },
});

const note = computed(() => noteNumerique(props.prestataire.note));
const metier = computed(() => props.prestataire.type ?? props.prestataire.type_professionnel);
const services = computed(() => props.prestataire.services ?? []);

const lieu = computed(() => [props.prestataire.quartier, props.prestataire.ville].filter(Boolean).join(', '));

const prixMinimum = computed(() => {
    const prix = services.value.map((service) => Number(service.prix)).filter(Number.isFinite);

    return prix.length ? formatCurrency(Math.min(...prix)) : null;
});

/** Trois prestations au plus, le reste est annonce par un compteur. */
const apercuServices = computed(() => {
    const noms = services.value.slice(0, 3).map((service) => service.nom);
    const reste = services.value.length - noms.length;

    return noms.join(', ') + (reste > 0 ? ` +${reste}` : '');
});
</script>

<template>
    <article class="group relative flex h-full flex-col overflow-hidden rounded-xl border border-kc-border bg-kc-surface transition-colors duration-base hover:border-kc-field">
        <KcMedia
            :src="prestataire.photo_vitrine"
            :alt="t('pages.client.rechercher.salon_alt', { name: prestataire.nom })"
            :class="prestataire.photo_vitrine ? 'aspect-[4/3]' : 'aspect-[5/2] sm:aspect-[4/3]'"
            zoom
        />

        <div class="flex flex-1 flex-col p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <component :is="headingTag" class="min-w-0 text-base font-semibold leading-snug text-kc-text">
                    <Link :href="route('client.prestataire.show', prestataire.id)" class="after:absolute after:inset-0 after:rounded-xl">
                        {{ prestataire.nom }}
                    </Link>
                </component>

                <p v-if="note !== null" class="tabular flex shrink-0 items-center gap-1 text-sm">
                    <Star class="h-4 w-4 fill-kc-accent text-kc-accent-strong" aria-hidden="true" />
                    <span class="sr-only">{{ t('rating.label') }}</span>
                    <span class="font-semibold text-kc-text">{{ noteAffichee(note) }}</span>
                    <span class="text-kc-text-subtle">({{ prestataire.nombre_avis ?? 0 }})</span>
                </p>
                <p v-else class="shrink-0 text-sm text-kc-text-subtle">{{ t('pages.client.rechercher.no_review') }}</p>
            </div>

            <p class="mt-1 text-sm text-kc-text-subtle">
                <template v-if="metier">{{ metierLabel(metier) }} · </template>{{ lieu }}
            </p>

            <p v-if="apercuServices" class="mt-3 line-clamp-2 text-sm leading-6 text-kc-text-muted">{{ apercuServices }}</p>

            <div class="mt-auto flex min-h-9 items-center justify-between gap-3 pt-4">
                <!-- Sans liste de prestations fournie (favoris), aucun tarif n'est annonce. -->
                <p class="text-sm font-medium text-kc-text">
                    <template v-if="prixMinimum">{{ t('pages.client.rechercher.from_price', { price: prixMinimum }) }}</template>
                    <template v-else-if="prestataire.services">{{ t('pages.client.rechercher.on_quote') }}</template>
                </p>

                <KcButton
                    v-if="bookable"
                    variant="primary"
                    size="sm"
                    class="relative"
                    :href="route('client.prestataire.reserver', prestataire.id)"
                    :aria-label="`${t('pages.client.rechercher.actions.book')} : ${prestataire.nom}`"
                >
                    {{ t('pages.client.rechercher.actions.book') }}
                </KcButton>
            </div>

            <slot name="footer" />
        </div>
    </article>
</template>
