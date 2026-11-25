<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcBreadcrumb from '@/Components/KcBreadcrumb.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcCartePrestation from '@/Components/KcCartePrestation.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcRating from '@/Components/KcRating.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { ArrowLeft, Heart, Home, MapPin, MapPinned, MessageSquare, Phone, Scissors, Star } from 'lucide-vue-next';
import { noteNumerique } from '@/utils/note';
import { t } from '@/utils/i18n';

const props = defineProps({
    prestataire: Object,
    est_favori: { type: Boolean, default: false },
});

const page = usePage();
const isClient = page.props.auth?.user?.role === 'client';
const isLoggedIn = Boolean(page.props.auth?.user);

// L'etat du favori est mis a jour localement apres l'appel : le serveur
// reste seul juge de l'etat reel (le props `est_favori` fait foi).
const favori = ref(props.est_favori);
const favoriEnCours = ref(false);

const services = computed(() => props.prestataire?.services ?? []);
const photos = computed(() => props.prestataire?.photos ?? []);
const avis = computed(() => props.prestataire?.avis ?? []);

const servicesLabel = computed(() => {
    if (!services.value.length) {
        return t('pages.client.prestataire.services_none');
    }

    return services.value.length > 1
        ? t('pages.client.prestataire.services_many', { count: services.value.length })
        : t('pages.client.prestataire.services_one');
});

const avisLabel = computed(() => {
    if (!avis.value.length) {
        return t('pages.client.prestataire.reviews_none');
    }

    return avis.value.length > 1
        ? t('pages.client.prestataire.reviews_many', { count: avis.value.length })
        : t('pages.client.prestataire.reviews_one');
});

const breadcrumbItems = computed(() => [
    { label: t('pages.client.prestataire.breadcrumb.home'), href: route('home') },
    { label: t('pages.client.prestataire.breadcrumb.professionals'), href: route('client.recherche') },
    { label: props.prestataire?.nom ?? t('pages.client.prestataire.breadcrumb.fallback') },
]);

/**
 * La note globale arrive du backend au format francais (« 4,9 ») :
 * on la convertit en nombre pour l'affichage en etoiles.
 */

const noteGlobale = computed(() => noteNumerique(props.prestataire?.note));

function noteAvis(avisItem) {
    return noteNumerique(avisItem?.note);
}

/**
 * Ajoute ou retire le professionnel des favoris du client connecte.
 *
 * L'etat local n'est inverse qu'apres le succes de l'appel : en cas
 * d'echec (session expirée, quota), l'interface reste fidele a la base.
 */
function basculerFavori() {
    if (favoriEnCours.value) {
        return;
    }

    favoriEnCours.value = true;

    // `onSuccess` n'est appele que si la reponse du serveur est un succes :
    // en cas d'erreur (404, 422, 500), l'etat local n'est pas inverse et
    // l'interface reste fidele a la base.
    const options = {
        preserveState: true,
        onSuccess: () => {
            favori.value = !favori.value;
        },
        onError: () => {
            favoriEnCours.value = false;
        },
        onFinish: () => {
            favoriEnCours.value = false;
        },
    };

    if (favori.value) {
        router.delete(route('client.favoris.destroy', props.prestataire.id), options);
    } else {
        router.post(route('client.favoris.store', props.prestataire.id), {}, options);
    }
}
</script>

<template>
    <Head :title="props.prestataire.nom" />

    <PublicLayout>
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
            <KcBreadcrumb :items="breadcrumbItems" />

            <div class="mt-6">
                <KcButton variant="outline" size="md" :href="route('client.recherche')">
                    <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                    {{ t('pages.client.prestataire.back') }}
                </KcButton>
            </div>

            <div v-if="props.prestataire.photo_vitrine" class="mt-6 overflow-hidden rounded-lg border border-kc-border bg-kc-surface-3 shadow-card">
                <img
                    :src="props.prestataire.photo_vitrine"
                    :alt="t('pages.client.prestataire.salon_alt', { name: props.prestataire.nom })"
                    class="aspect-[2/1] max-h-[480px] w-full object-cover"
                />
            </div>

            <section class="mt-6 grid gap-6 lg:grid-cols-[1fr_0.82fr] lg:items-start">
                <KcCard featured :padded="false">
                    <div class="bg-gradient-to-br from-kc-accent-soft via-kc-cream to-kc-warning-soft p-6 sm:p-8 lg:p-10">
                        <div class="flex flex-wrap items-center gap-2">
                            <KcBadge variant="emerald" dot>{{ t('pages.client.prestataire.verified') }}</KcBadge>
                            <KcBadge v-if="props.prestataire.accepte_domicile" variant="amber" dot>
                                {{ t('pages.client.prestataire.at_home') }}
                            </KcBadge>
                        </div>

                        <h1 class="mt-4 font-display text-3xl font-black leading-tight text-kc-text sm:text-4xl">
                            {{ props.prestataire.nom }}
                        </h1>
                        <p class="mt-3 kc-eyebrow">
                            {{ props.prestataire.type_professionnel || t('pages.client.prestataire.type_fallback') }}
                        </p>

                        <p class="mt-5 max-w-xl text-sm leading-6 text-kc-text-muted">{{ props.prestataire.bio }}</p>

                        <dl class="mt-6 grid gap-3 border-y border-kc-border py-5 text-sm text-kc-text-muted">
                            <div class="flex items-center gap-2">
                                <MapPin class="h-4 w-4 shrink-0 text-kc-accent" aria-hidden="true" />
                                <dt class="sr-only">{{ t('pages.client.prestataire.labels.city') }}</dt>
                                <dd>{{ props.prestataire.ville }}</dd>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <Star class="h-4 w-4 shrink-0 text-kc-warning" aria-hidden="true" />
                                <dt class="sr-only">{{ t('pages.client.prestataire.labels.global_rating') }}</dt>
                                <dd>
                                    <KcRating
                                        v-if="noteGlobale !== null"
                                        :note="noteGlobale"
                                        :count="props.prestataire.nombre_avis ?? null"
                                        size="sm"
                                    />
                                    <span v-else class="text-kc-text-subtle">{{ t('pages.client.prestataire.reviews_none') }}</span>
                                </dd>
                            </div>
                            <div
                                v-if="props.prestataire.quartier || props.prestataire.adresse_salon"
                                class="flex items-start gap-2"
                            >
                                <MapPinned class="mt-0.5 h-4 w-4 shrink-0 text-kc-text-subtle" aria-hidden="true" />
                                <dt class="sr-only">{{ t('pages.client.prestataire.labels.address') }}</dt>
                                <dd class="leading-6">
                                    <span v-if="props.prestataire.quartier">{{ props.prestataire.quartier }}<span v-if="props.prestataire.adresse_salon"> · </span></span>{{ props.prestataire.adresse_salon }}
                                </dd>
                            </div>
                            <div v-if="props.prestataire.telephone_salon" class="flex items-center gap-2">
                                <Phone class="h-4 w-4 shrink-0 text-kc-text-subtle" aria-hidden="true" />
                                <dt class="sr-only">{{ t('pages.client.prestataire.labels.phone') }}</dt>
                                <dd>
                                    <a
                                        :href="`tel:${props.prestataire.telephone_salon}`"
                                        class="kc-link font-bold text-kc-accent underline decoration-kc-accent-border underline-offset-4 hover:text-kc-accent-strong"
                                    >
                                        {{ props.prestataire.telephone_salon }}
                                    </a>
                                </dd>
                            </div>
                            <div v-if="props.prestataire.accepte_domicile" class="flex items-center gap-2">
                                <Home class="h-4 w-4 shrink-0 text-kc-success" aria-hidden="true" />
                                <dt class="sr-only">{{ t('pages.client.prestataire.labels.home_service') }}</dt>
                                <dd class="font-semibold text-kc-success">
                                    {{ t('pages.client.prestataire.home_available') }}
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-8 flex flex-wrap gap-3">
                            <KcButton
                                v-if="isClient"
                                variant="primary"
                                size="lg"
                                :href="route('client.prestataire.reserver', props.prestataire.id)"
                            >
                                {{ t('pages.client.prestataire.actions.book') }}
                            </KcButton>
                            <KcButton v-else-if="!isLoggedIn" variant="primary" size="lg" :href="route('login')">
                                {{ t('pages.client.prestataire.actions.login') }}
                            </KcButton>
                            <p
                                v-else
                                class="inline-flex min-h-12 items-center rounded-lg border border-kc-border bg-kc-surface-2 px-5 py-3 text-sm font-bold text-kc-text-muted"
                            >
                                {{ t('pages.client.prestataire.actions.client_only') }}
                            </p>

                            <KcButton
                                v-if="isClient"
                                variant="outline"
                                size="lg"
                                type="button"
                                :disabled="favoriEnCours"
                                :aria-pressed="favori"
                                :aria-label="favori ? t('pages.client.prestataire.actions.favorite_remove') : t('pages.client.prestataire.actions.favorite_add')"
                                @click="basculerFavori"
                            >
                                <Heart
                                    class="h-4 w-4"
                                    :class="favori ? 'fill-kc-danger text-kc-danger' : ''"
                                    aria-hidden="true"
                                />
                                {{ favori ? t('pages.client.prestataire.actions.favorite_remove') : t('pages.client.prestataire.actions.favorite_add') }}
                            </KcButton>
                        </div>
                    </div>
                </KcCard>

                <div>
                    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="inline-flex items-center gap-2 kc-eyebrow">
                                <Scissors class="h-4 w-4" aria-hidden="true" />
                                {{ t('pages.client.prestataire.catalogue') }}
                            </p>
                            <h2 class="mt-2 font-display text-xl font-black leading-tight text-kc-text">
                                {{ t('pages.client.prestataire.services_title') }}
                            </h2>
                        </div>
                        <span class="kc-label">
                            {{ servicesLabel }}
                        </span>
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
                        :title="t('pages.client.prestataire.services_empty.title')"
                        :description="t('pages.client.prestataire.services_empty.description')"
                    >
                        <template #icon>
                            <Scissors class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </div>
            </section>

            <section class="mt-10">
                <div class="mb-5 flex flex-wrap items-end justify-between gap-3 border-b border-kc-border pb-4">
                    <div>
                        <p class="kc-eyebrow">{{ t('pages.client.prestataire.reviews_eyebrow') }}</p>
                        <h2 class="mt-2 font-display text-xl font-black leading-tight text-kc-text">
                            {{ t('pages.client.prestataire.reviews_title') }}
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
                                :label="t('pages.client.prestataire.review_rating_label')"
                            />
                        </div>

                        <p class="mt-3 text-sm leading-6 text-kc-text-muted">{{ avisItem.commentaire }}</p>
                    </KcCard>
                </div>

                <KcEmptyState
                    v-else
                    :title="t('pages.client.prestataire.reviews_empty.title')"
                    :description="t('pages.client.prestataire.reviews_empty.description')"
                >
                    <template #icon>
                        <MessageSquare class="h-4 w-4" aria-hidden="true" />
                    </template>
                </KcEmptyState>
            </section>

            <section v-if="photos.length" class="mt-10">
                <div class="mb-5 border-b border-kc-border pb-4">
                    <p class="kc-eyebrow">{{ t('pages.client.prestataire.gallery_eyebrow') }}</p>
                    <h2 class="mt-2 font-display text-xl font-black leading-tight text-kc-text">{{ t('pages.client.prestataire.gallery_title') }}</h2>
                </div>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    <figure
                        v-for="(photo, index) in photos"
                        :key="photo"
                        class="aspect-square overflow-hidden rounded-lg border border-kc-border bg-kc-surface-3 shadow-card"
                    >
                        <img
                            :src="photo"
                            :alt="t('pages.client.prestataire.photo_alt', { index: index + 1, name: props.prestataire.nom })"
                            loading="lazy"
                            class="h-full w-full object-cover transition duration-300 hover:scale-[1.03]"
                        />
                    </figure>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>
