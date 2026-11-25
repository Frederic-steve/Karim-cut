<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Eye, Home, MapPin, MapPinned, MessageSquare, Phone, Scissors, Star } from 'lucide-vue-next';
import { computed } from 'vue';
import { t } from '@/utils/i18n';
import { typeProfessionnelLabel } from '@/utils/statut';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcCartePrestation from '@/Components/KcCartePrestation.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcRating from '@/Components/KcRating.vue';
import { noteNumerique } from '@/utils/note';

const props = defineProps({
    prestataire: Object,
    statut_validation: String,
});

const services = computed(() => props.prestataire?.services ?? []);
const photos = computed(() => props.prestataire?.photos ?? []);
const avis = computed(() => props.prestataire?.avis ?? []);

const servicesLabel = computed(() => {
    if (!services.value.length) {
        return t('pages.prestataire.apercu.services_none');
    }

    return services.value.length > 1
        ? t('pages.prestataire.apercu.services_many', { count: services.value.length })
        : t('pages.prestataire.apercu.services_one');
});

const avisLabel = computed(() => {
    if (!avis.value.length) {
        return t('pages.prestataire.apercu.avis_none');
    }

    return avis.value.length > 1
        ? t('pages.prestataire.apercu.avis_many', { count: avis.value.length })
        : t('pages.prestataire.apercu.avis_one');
});

/**
 * La note globale arrive du backend au format francais (« 4,9 ») ou null.
 * On la convertit en nombre pour l'affichage en etoiles.
 */

const noteGlobale = computed(() => noteNumerique(props.prestataire?.note));

function noteAvis(avisItem) {
    return noteNumerique(avisItem?.note);
}
</script>

<template>
    <Head :title="t('pages.prestataire.apercu.head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.prestataire.apercu.eyebrow')"
                :title="t('pages.prestataire.apercu.title')"
                :subtitle="t('pages.prestataire.apercu.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('prestataire.profil.edit')" variant="outline" size="lg">
                        {{ t('pages.prestataire.apercu.edit_profile') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <KcAlert
                    v-if="props.statut_validation !== 'valide'"
                    variant="warning"
                    :title="t('pages.prestataire.apercu.private_title')"
                >
                    {{ t('pages.prestataire.apercu.private_message') }}
                </KcAlert>

                <KcAlert
                    v-else
                    variant="success"
                    :title="t('pages.prestataire.apercu.visible_title')"
                >
                    {{ t('pages.prestataire.apercu.visible_message') }}
                </KcAlert>

                <div v-if="props.prestataire?.photo_vitrine" class="overflow-hidden rounded-lg border border-kc-border bg-kc-surface-3 shadow-card">
                    <img
                        :src="props.prestataire.photo_vitrine"
                        :alt="t('pages.prestataire.apercu.alt_cover', { nom: props.prestataire.nom })"
                        class="aspect-[2/1] max-h-[480px] w-full object-cover"
                    />
                </div>

                <section class="grid gap-6 lg:grid-cols-[1fr_0.82fr] lg:items-start">
                    <KcCard featured :padded="false">
                        <div class="bg-gradient-to-br from-kc-accent-soft via-kc-cream to-kc-warning-soft p-6 sm:p-8 lg:p-10">
                            <div class="flex flex-wrap items-center gap-2">
                                <KcBadge variant="emerald" dot>{{ t('pages.prestataire.apercu.verified_badge') }}</KcBadge>
                                <KcBadge v-if="props.prestataire?.accepte_domicile" variant="amber" dot>
                                    {{ t('libelles.a_domicile') }}
                                </KcBadge>
                            </div>

                            <h2 class="mt-4 font-display text-3xl font-black leading-tight text-kc-text sm:text-4xl">
                                {{ props.prestataire?.nom }}
                            </h2>

                            <p class="mt-3 kc-eyebrow">{{ typeProfessionnelLabel(props.prestataire?.type_professionnel) }}</p>

                            <p class="mt-5 max-w-xl text-sm leading-6 text-kc-text-muted">{{ props.prestataire?.bio }}</p>

                            <dl class="mt-6 grid gap-3 border-y border-kc-border py-5 text-sm text-kc-text-muted">
                                <div class="flex items-center gap-2">
                                    <MapPin class="h-4 w-4 shrink-0 text-kc-accent" aria-hidden="true" />
                                    <dt class="sr-only">{{ t('pages.prestataire.apercu.city_label') }}</dt>
                                    <dd>{{ props.prestataire?.ville }}</dd>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <Star class="h-4 w-4 shrink-0 text-kc-warning" aria-hidden="true" />
                                    <dt class="sr-only">{{ t('pages.prestataire.apercu.rating_label') }}</dt>
                                    <dd>
                                        <KcRating
                                            v-if="noteGlobale !== null"
                                            :note="noteGlobale"
                                            :count="props.prestataire?.nombre_avis ?? null"
                                            size="sm"
                                        />
                                        <span v-else class="text-kc-text-subtle">{{ t('pages.prestataire.apercu.no_review') }}</span>
                                    </dd>
                                </div>
                                <div
                                    v-if="props.prestataire?.quartier || props.prestataire?.adresse_salon"
                                    class="flex items-start gap-2"
                                >
                                    <MapPinned class="mt-0.5 h-4 w-4 shrink-0 text-kc-text-subtle" aria-hidden="true" />
                                    <dt class="sr-only">{{ t('pages.prestataire.apercu.address_label') }}</dt>
                                    <dd class="leading-6">
                                        <span v-if="props.prestataire?.quartier">{{ props.prestataire.quartier }}<span v-if="props.prestataire?.adresse_salon"> · </span></span>{{ props.prestataire?.adresse_salon }}
                                    </dd>
                                </div>
                                <div v-if="props.prestataire?.telephone_salon" class="flex items-center gap-2">
                                    <Phone class="h-4 w-4 shrink-0 text-kc-text-subtle" aria-hidden="true" />
                                    <dt class="sr-only">{{ t('pages.prestataire.apercu.phone_label') }}</dt>
                                    <dd>
                                        <a
                                            :href="`tel:${props.prestataire.telephone_salon}`"
                                            class="kc-link font-bold text-kc-accent underline decoration-kc-accent-border underline-offset-4 hover:text-kc-accent-strong"
                                        >
                                            {{ props.prestataire.telephone_salon }}
                                        </a>
                                    </dd>
                                </div>
                                <div v-if="props.prestataire?.accepte_domicile" class="flex items-center gap-2">
                                    <Home class="h-4 w-4 shrink-0 text-kc-success" aria-hidden="true" />
                                    <dt class="sr-only">{{ t('pages.prestataire.apercu.home_service_label') }}</dt>
                                    <dd class="font-semibold text-kc-success">
                                        {{ t('pages.prestataire.apercu.home_available') }}
                                    </dd>
                                </div>
                            </dl>

                            <div class="mt-8 flex flex-wrap items-center gap-3">
                                <p class="inline-flex min-h-12 items-center rounded-lg border border-kc-border bg-kc-surface/70 px-5 py-3 text-sm font-bold text-kc-text-muted">
                                    <Eye class="mr-2 h-4 w-4" aria-hidden="true" />
                                    {{ t('pages.prestataire.apercu.client_preview') }}
                                </p>
                            </div>
                        </div>
                    </KcCard>

                    <div>
                        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <p class="inline-flex items-center gap-2 kc-eyebrow">
                                    <Scissors class="h-4 w-4" aria-hidden="true" />
                                    {{ t('pages.prestataire.apercu.catalogue_label') }}
                                </p>
                                <h2 class="mt-2 font-display text-xl font-black leading-tight text-kc-text">
                                    {{ t('pages.prestataire.apercu.services_title') }}
                                </h2>
                            </div>
                            <span class="kc-label">{{ servicesLabel }}</span>
                        </div>

                        <!-- Une carte par prestation : illustration, description, prix, lieu, durée. -->
                        <div v-if="services.length" class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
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
                            v-if="!services.length"
                            :title="t('pages.prestataire.apercu.empty_services_title')"
                            :description="t('pages.prestataire.apercu.empty_services_description')"
                        >
                            <template #icon>
                                <Scissors class="h-4 w-4" aria-hidden="true" />
                            </template>
                            <template #action>
                                <KcButton :href="route('prestataire.services')" variant="primary" size="lg">
                                    {{ t('pages.prestataire.apercu.add_service') }}
                                </KcButton>
                            </template>
                        </KcEmptyState>
                    </div>
                </section>

                <section class="mt-10">
                    <div class="mb-5 flex flex-wrap items-end justify-between gap-3 border-b border-kc-border pb-4">
                        <div>
                            <p class="kc-eyebrow">{{ t('pages.prestataire.apercu.reviews_label') }}</p>
                            <h2 class="mt-2 font-display text-xl font-black leading-tight text-kc-text">
                                {{ t('pages.prestataire.apercu.reviews_title') }}
                            </h2>
                        </div>
                        <span class="kc-label">{{ avisLabel }}</span>
                    </div>

                    <div v-if="avis.length" class="grid gap-4 md:grid-cols-2">
                        <KcCard v-for="avisItem in avis" :key="avisItem.id">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-black leading-tight text-kc-text">{{ avisItem.auteur }}</p>
                                    <p class="mt-1 text-xs text-kc-text-subtle">{{ avisItem.date }}</p>
                                </div>
                                <KcRating
                                    v-if="noteAvis(avisItem) !== null"
                                    :note="noteAvis(avisItem)"
                                    size="sm"
                                    :label="t('pages.prestataire.apercu.review_rating_label')"
                                />
                            </div>

                            <p class="mt-3 text-sm leading-6 text-kc-text-muted">{{ avisItem.commentaire }}</p>
                        </KcCard>
                    </div>

                    <KcEmptyState
                        v-else
                        :title="t('pages.prestataire.apercu.empty_reviews_title')"
                        :description="t('pages.prestataire.apercu.empty_reviews_description')"
                    >
                        <template #icon>
                            <MessageSquare class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </section>

                <section v-if="photos.length" class="mt-10">
                    <div class="mb-5 border-b border-kc-border pb-4">
                        <p class="kc-eyebrow">{{ t('pages.prestataire.apercu.images_label') }}</p>
                        <h2 class="mt-2 font-display text-xl font-black leading-tight text-kc-text">{{ t('pages.prestataire.apercu.images_title') }}</h2>
                    </div>
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                        <figure
                            v-for="(photo, index) in photos"
                            :key="photo"
                            class="aspect-square overflow-hidden rounded-lg border border-kc-border bg-kc-surface-3 shadow-card"
                        >
                            <img
                                :src="photo"
                                :alt="t('pages.prestataire.apercu.alt_photo', { number: index + 1, nom: props.prestataire?.nom })"
                                loading="lazy"
                                class="h-full w-full object-cover transition duration-300 hover:scale-[1.03]"
                            />
                        </figure>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
