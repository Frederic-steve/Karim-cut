<script setup>
import { BadgeCheck, Home, MapPin, MessageSquare, Phone, Scissors } from 'lucide-vue-next';
import { computed } from 'vue';
import KcCartePrestation from '@/Components/KcCartePrestation.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcMedia from '@/Components/KcMedia.vue';
import KcRating from '@/Components/KcRating.vue';
import { t } from '@/utils/i18n';
import { noteNumerique } from '@/utils/note';
import { formatCurrency } from '@/utils/currency';
import { metierLabel } from '@/utils/statut';

/**
 * Fiche d'un salon : photos, presentation, prestations, avis et coordonnees.
 *
 * Partagee par la page publique et par l'apercu de l'espace professionnel :
 * le salon voit exactement ce que voient ses clients.
 */
const props = defineProps({
    prestataire: { type: Object, required: true },
    /** Fiche validee par la plateforme. */
    verified: { type: Boolean, default: false },
    /** Niveau du titre : h1 sur la page publique, h2 dans l'apercu. */
    headingTag: { type: String, default: 'h1' },
});

const services = computed(() => props.prestataire.services ?? []);
const avis = computed(() => props.prestataire.avis ?? []);
const note = computed(() => noteNumerique(props.prestataire.note));

/** La photo de vitrine d'abord, puis la galerie, sans doublon. */
const photos = computed(() => [
    ...new Set([props.prestataire.photo_vitrine, ...(props.prestataire.photos ?? [])].filter(Boolean)),
]);
const mosaique = computed(() => (photos.value.length >= 3 ? photos.value.slice(0, 3) : photos.value.slice(0, 1)));
const galerie = computed(() => photos.value.slice(mosaique.value.length));
const enMosaique = computed(() => mosaique.value.length === 3);

/** Prix d'appel : la prestation la moins chere. */
const prixMinimum = computed(() => {
    const prix = services.value.map((service) => Number(service.prix)).filter((valeur) => Number.isFinite(valeur) && valeur > 0);

    return prix.length ? formatCurrency(Math.min(...prix)) : null;
});

const adresse = computed(() => [props.prestataire.adresse_salon, props.prestataire.quartier, props.prestataire.ville].filter(Boolean).join(', '));

function compteur(nombre, famille) {
    if (! nombre) {
        return t(`pages.client.prestataire.${famille}_none`);
    }

    return nombre > 1
        ? t(`pages.client.prestataire.${famille}_many`, { count: nombre })
        : t(`pages.client.prestataire.${famille}_one`);
}

function photoAlt(index) {
    return index === 0
        ? t('pages.client.prestataire.salon_alt', { name: props.prestataire.nom })
        : t('pages.client.prestataire.photo_alt', { index: index + 1, name: props.prestataire.nom });
}

function cadrePhoto(index) {
    if (! enMosaique.value) {
        return 'aspect-[16/10] sm:aspect-auto sm:h-72 lg:h-[22rem] [&_img]:object-[center_30%]';
    }

    return index === 0
        ? 'col-span-2 aspect-[16/10] sm:col-span-1 sm:row-span-2 sm:aspect-auto sm:min-h-[22rem]'
        : 'aspect-[4/3] sm:aspect-auto';
}
</script>

<template>
    <div>
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <component :is="headingTag" class="font-display text-[2rem] font-medium leading-[1.1] text-kc-text sm:text-[2.75rem]">
                    {{ prestataire.nom }}
                </component>

                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-kc-text-muted">
                    <span>{{ metierLabel(prestataire.type_professionnel) }} · {{ prestataire.ville }}</span>
                    <KcRating v-if="note !== null" :note="note" :count="prestataire.nombre_avis ?? null" size="sm" />
                    <span v-else>{{ t('pages.client.prestataire.reviews_none') }}</span>
                    <span v-if="verified" class="inline-flex items-center gap-1.5 text-kc-success">
                        <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.client.prestataire.verified') }}
                    </span>
                </div>
            </div>

            <div v-if="$slots.actions" class="flex shrink-0 flex-wrap items-center gap-2">
                <slot name="actions" />
            </div>
        </header>

        <!-- Photos -->
        <div
            class="mt-6 grid gap-2 overflow-hidden rounded-2xl sm:gap-3"
            :class="enMosaique ? 'grid-cols-2 sm:grid-cols-[2fr_1fr] sm:grid-rows-2' : ''"
        >
            <KcMedia
                v-for="(photo, index) in mosaique.length ? mosaique : [null]"
                :key="photo ?? 'repli'"
                :src="photo"
                :alt="photoAlt(index)"
                :eager="index === 0"
                :class="cadrePhoto(index)"
            />
        </div>

        <!-- Raccourcis vers les sections de la fiche. -->
        <nav class="mt-6 flex gap-1 overflow-x-auto border-b border-kc-border" :aria-label="t('pages.client.prestataire.nav_label')">
            <a href="#fiche-prestations" class="whitespace-nowrap border-b-2 border-transparent px-3 py-2.5 text-sm font-medium text-kc-text-muted hover:border-kc-accent hover:text-kc-text">
                {{ t('pages.client.prestataire.nav_services') }} <span class="tabular text-kc-text-subtle">{{ services.length }}</span>
            </a>
            <a v-if="galerie.length" href="#fiche-photos" class="whitespace-nowrap border-b-2 border-transparent px-3 py-2.5 text-sm font-medium text-kc-text-muted hover:border-kc-accent hover:text-kc-text">
                {{ t('pages.client.prestataire.nav_photos') }} <span class="tabular text-kc-text-subtle">{{ galerie.length }}</span>
            </a>
            <a href="#fiche-avis" class="whitespace-nowrap border-b-2 border-transparent px-3 py-2.5 text-sm font-medium text-kc-text-muted hover:border-kc-accent hover:text-kc-text">
                {{ t('pages.client.prestataire.nav_reviews') }} <span class="tabular text-kc-text-subtle">{{ avis.length }}</span>
            </a>
        </nav>

        <div class="mt-8 grid gap-10 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-12">
            <!-- Infos pratiques et reservation : en tete sur telephone, collantes sur grand ecran. -->
            <aside class="lg:order-2">
                <div class="divide-y divide-kc-border rounded-xl border border-kc-border bg-kc-surface lg:sticky lg:top-24">
                    <div v-if="prixMinimum || note !== null" class="grid grid-cols-2 gap-4 p-5">
                        <div v-if="prixMinimum">
                            <p class="text-sm text-kc-text-muted">{{ t('pages.client.prestataire.from_price') }}</p>
                            <p class="tabular mt-1 whitespace-nowrap text-lg font-semibold text-kc-text">{{ prixMinimum }}</p>
                        </div>
                        <div v-if="note !== null">
                            <p class="text-sm text-kc-text-muted">{{ t('pages.client.prestataire.labels.global_rating') }}</p>
                            <p class="tabular mt-1 text-lg font-semibold text-kc-text">{{ prestataire.note }}<span class="text-sm font-normal text-kc-text-subtle"> / 5</span></p>
                        </div>
                    </div>

                    <div class="p-5">
                        <h2 class="text-base font-semibold text-kc-text">{{ t('pages.client.prestataire.info_title') }}</h2>
                        <dl class="mt-4 space-y-4 text-sm">
                            <div v-if="adresse" class="flex gap-3">
                                <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-kc-accent-strong" aria-hidden="true" />
                                <div>
                                    <dt class="text-kc-text-muted">{{ t('pages.client.prestataire.labels.address') }}</dt>
                                    <dd class="mt-0.5 leading-5 text-kc-text">{{ adresse }}</dd>
                                </div>
                            </div>
                            <div v-if="prestataire.telephone_salon" class="flex gap-3">
                                <Phone class="mt-0.5 h-4 w-4 shrink-0 text-kc-accent-strong" aria-hidden="true" />
                                <div>
                                    <dt class="text-kc-text-muted">{{ t('pages.client.prestataire.labels.phone') }}</dt>
                                    <dd class="mt-0.5">
                                        <a :href="`tel:${prestataire.telephone_salon}`" class="tabular font-medium text-kc-text underline decoration-kc-accent underline-offset-4">
                                            {{ prestataire.telephone_salon }}
                                        </a>
                                    </dd>
                                </div>
                            </div>
                            <div v-if="prestataire.accepte_domicile" class="flex gap-3">
                                <Home class="mt-0.5 h-4 w-4 shrink-0 text-kc-accent-strong" aria-hidden="true" />
                                <div>
                                    <dt class="text-kc-text-muted">{{ t('pages.client.prestataire.labels.home_service') }}</dt>
                                    <dd class="mt-0.5 leading-5 text-kc-text">{{ t('pages.client.prestataire.home_available') }}</dd>
                                </div>
                            </div>
                        </dl>
                    </div>

                    <div v-if="$slots.booking" class="grid gap-2 p-5">
                        <slot name="booking" />
                    </div>
                </div>
            </aside>

            <div class="min-w-0 space-y-12">
                <section v-if="prestataire.bio">
                    <h2 class="font-display text-2xl font-medium text-kc-text">{{ t('pages.client.prestataire.about_title') }}</h2>
                    <p class="mt-3 max-w-prose whitespace-pre-line text-base leading-7 text-kc-text-body">{{ prestataire.bio }}</p>
                </section>

                <section id="fiche-prestations" class="scroll-mt-24">
                    <div class="flex items-baseline justify-between gap-3">
                        <h2 class="font-display text-2xl font-medium text-kc-text">{{ t('pages.client.prestataire.services_title') }}</h2>
                        <span class="shrink-0 text-sm text-kc-text-subtle">{{ compteur(services.length, 'services') }}</span>
                    </div>

                    <div v-if="services.length" class="mt-5 grid gap-4 sm:grid-cols-2">
                        <KcCartePrestation
                            v-for="service in services"
                            :key="service.id"
                            :nom="service.nom"
                            :description="service.description"
                            :image="service.image"
                            :prix="service.prix"
                            :duree="service.duree"
                            :lieu="service.type"
                            :categorie="service.categorie"
                            :variantes="service.variantes"
                        />
                    </div>
                    <KcEmptyState
                        v-else
                        class="mt-5"
                        :title="t('pages.client.prestataire.services_empty.title')"
                        :description="t('pages.client.prestataire.services_empty.description')"
                    >
                        <template #icon><Scissors aria-hidden="true" /></template>
                        <template v-if="$slots['services-empty']" #action><slot name="services-empty" /></template>
                    </KcEmptyState>
                </section>

                <section v-if="galerie.length" id="fiche-photos" class="scroll-mt-24">
                    <h2 class="font-display text-2xl font-medium text-kc-text">{{ t('pages.client.prestataire.gallery_title') }}</h2>
                    <div class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3">
                        <KcMedia
                            v-for="(photo, index) in galerie"
                            :key="photo"
                            :src="photo"
                            :alt="photoAlt(index + mosaique.length)"
                            class="aspect-[4/3] rounded-xl"
                        />
                    </div>
                </section>

                <section id="fiche-avis" class="scroll-mt-24">
                    <div class="flex items-baseline justify-between gap-3">
                        <h2 class="font-display text-2xl font-medium text-kc-text">{{ t('pages.client.prestataire.reviews_title') }}</h2>
                        <span class="shrink-0 text-sm text-kc-text-subtle">{{ compteur(avis.length, 'reviews') }}</span>
                    </div>

                    <ul v-if="avis.length" class="mt-3 divide-y divide-kc-border">
                        <li v-for="avisItem in avis" :key="avisItem.id" class="py-5">
                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                                <p class="text-sm font-semibold text-kc-text">{{ avisItem.auteur }}</p>
                                <KcRating
                                    v-if="noteNumerique(avisItem.note) !== null"
                                    :note="noteNumerique(avisItem.note)"
                                    size="sm"
                                    :label="t('pages.client.prestataire.review_rating_label')"
                                />
                            </div>
                            <p class="mt-2 max-w-prose text-sm leading-6 text-kc-text-body">{{ avisItem.commentaire }}</p>
                            <p class="mt-1.5 text-sm text-kc-text-subtle">{{ avisItem.date }}</p>
                        </li>
                    </ul>
                    <KcEmptyState
                        v-else
                        class="mt-5"
                        :title="t('pages.client.prestataire.reviews_empty.title')"
                        :description="t('pages.client.prestataire.reviews_empty.description')"
                    >
                        <template #icon><MessageSquare aria-hidden="true" /></template>
                    </KcEmptyState>
                </section>
            </div>
        </div>
    </div>
</template>
