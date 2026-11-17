<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { formatCurrency } from '@/utils/currency';
import { Clock, Eye, Home, MapPin, MapPinned, MessageSquare, Phone, Scissors, Star } from 'lucide-vue-next';
import { computed } from 'vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcRating from '@/Components/KcRating.vue';
import KcTable from '@/Components/KcTable.vue';
import { noteNumerique } from '@/utils/note';

const props = defineProps({
    prestataire: Object,
    statut_validation: String,
});

const types = {
    coiffeur: 'Coiffeur',
    coiffeuse: 'Coiffeuse',
    barbier: 'Barbier',
    salon_beaute: 'Salon de beauté',
};

const services = computed(() => props.prestataire?.services ?? []);
const photos = computed(() => props.prestataire?.photos ?? []);
const avis = computed(() => props.prestataire?.avis ?? []);

const servicesLabel = computed(() => {
    if (!services.value.length) {
        return 'Aucune prestation';
    }

    return services.value.length > 1
        ? `${services.value.length} prestations`
        : '1 prestation';
});

const avisLabel = computed(() => {
    if (!avis.value.length) {
        return 'Aucun avis';
    }

    return avis.value.length > 1
        ? `${avis.value.length} avis`
        : '1 avis';
});

/**
 * La note globale arrive du backend au format francais (« 4,9 ») ou null.
 * On la convertit en nombre pour l'affichage en etoiles.
 */

const noteGlobale = computed(() => noteNumerique(props.prestataire?.note));

function noteAvis(avisItem) {
    return noteNumerique(avisItem?.note);
}

function typeService(service) {
    return service?.type === 'domicile' ? 'À domicile' : 'Au salon';
}

function typeProfessionnel() {
    return types[props.prestataire?.type_professionnel] ?? 'Professionnel';
}
</script>

<template>
    <Head title="Aperçu de ma vitrine" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace prestataire"
                title="Aperçu de ma vitrine"
                subtitle="Voici exactement ce que les clients discoverront sur votre fiche publique."
            >
                <template #actions>
                    <KcButton :href="route('prestataire.profil.edit')" variant="outline" size="lg">
                        Modifier ma fiche
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <KcAlert
                    v-if="props.statut_validation !== 'valide'"
                    variant="warning"
                    title="Aperçu privé — votre fiche n'est pas encore visible par les clients"
                >
                    Tant que l'administration n'a pas validé votre profil, cette page reste votre seule
                    vue sur la vitrine publique : la page publique affiche une erreur 404 et vos
                    prestations n'apparaissent pas dans la recherche. Dès la validation, tout devient
                    visible automatiquement.
                </KcAlert>

                <KcAlert
                    v-else
                    variant="success"
                    title="Votre fiche est visible par les clients"
                >
                    Votre vitrine publique est en ligne : elle apparaît dans la recherche et les clients
                    peuvent réserver vos prestations.
                </KcAlert>

                <div v-if="props.prestataire?.photo_vitrine" class="overflow-hidden rounded-lg border border-stone-200 bg-stone-100 shadow-card">
                    <img
                        :src="props.prestataire.photo_vitrine"
                        :alt="`Salon ${props.prestataire.nom}`"
                        class="aspect-[2/1] max-h-[480px] w-full object-cover"
                    />
                </div>

                <section class="grid gap-6 lg:grid-cols-[1fr_0.82fr] lg:items-start">
                    <KcCard featured :padded="false">
                        <div class="bg-gradient-to-br from-rose-50 via-kc-cream to-amber-50 p-6 sm:p-8 lg:p-10">
                            <div class="flex flex-wrap items-center gap-2">
                                <KcBadge variant="emerald" dot>Profil professionnel vérifié</KcBadge>
                                <KcBadge v-if="props.prestataire?.accepte_domicile" variant="amber" dot>
                                    À domicile
                                </KcBadge>
                            </div>

                            <h2 class="mt-4 font-display text-3xl font-black leading-tight text-stone-900 sm:text-4xl">
                                {{ props.prestataire?.nom }}
                            </h2>

                            <p class="mt-3 kc-eyebrow">{{ typeProfessionnel() }}</p>

                            <p class="mt-5 max-w-xl text-sm leading-6 text-stone-600">{{ props.prestataire?.bio }}</p>

                            <dl class="mt-6 grid gap-3 border-y border-stone-200 py-5 text-sm text-stone-600">
                                <div class="flex items-center gap-2">
                                    <MapPin class="h-4 w-4 shrink-0 text-rose-700" aria-hidden="true" />
                                    <dt class="sr-only">Ville</dt>
                                    <dd>{{ props.prestataire?.ville }}</dd>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <Star class="h-4 w-4 shrink-0 text-amber-500" aria-hidden="true" />
                                    <dt class="sr-only">Note globale</dt>
                                    <dd>
                                        <KcRating
                                            v-if="noteGlobale !== null"
                                            :note="noteGlobale"
                                            :count="props.prestataire?.nombre_avis ?? null"
                                            size="sm"
                                        />
                                        <span v-else class="text-stone-500">Aucun avis</span>
                                    </dd>
                                </div>
                                <div
                                    v-if="props.prestataire?.quartier || props.prestataire?.adresse_salon"
                                    class="flex items-start gap-2"
                                >
                                    <MapPinned class="mt-0.5 h-4 w-4 shrink-0 text-stone-500" aria-hidden="true" />
                                    <dt class="sr-only">Adresse</dt>
                                    <dd class="leading-6">
                                        <span v-if="props.prestataire?.quartier">{{ props.prestataire.quartier }}<span v-if="props.prestataire?.adresse_salon"> · </span></span>{{ props.prestataire?.adresse_salon }}
                                    </dd>
                                </div>
                                <div v-if="props.prestataire?.telephone_salon" class="flex items-center gap-2">
                                    <Phone class="h-4 w-4 shrink-0 text-stone-500" aria-hidden="true" />
                                    <dt class="sr-only">Téléphone</dt>
                                    <dd>
                                        <a
                                            :href="`tel:${props.prestataire.telephone_salon}`"
                                            class="kc-link font-bold text-rose-700 underline decoration-rose-300 underline-offset-4 hover:text-rose-800"
                                        >
                                            {{ props.prestataire.telephone_salon }}
                                        </a>
                                    </dd>
                                </div>
                                <div v-if="props.prestataire?.accepte_domicile" class="flex items-center gap-2">
                                    <Home class="h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true" />
                                    <dt class="sr-only">Service à domicile</dt>
                                    <dd class="font-semibold text-emerald-700">
                                        Rendez-vous à domicile disponibles
                                    </dd>
                                </div>
                            </dl>

                            <div class="mt-8 flex flex-wrap items-center gap-3">
                                <p class="inline-flex min-h-12 items-center rounded-lg border border-stone-200 bg-white/70 px-5 py-3 text-sm font-bold text-stone-600">
                                    <Eye class="mr-2 h-4 w-4" aria-hidden="true" />
                                    Aperçu client
                                </p>
                            </div>
                        </div>
                    </KcCard>

                    <div>
                        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <p class="inline-flex items-center gap-2 kc-eyebrow">
                                    <Scissors class="h-4 w-4" aria-hidden="true" />
                                    Catalogue
                                </p>
                                <h2 class="mt-2 font-display text-xl font-black leading-tight text-stone-900">
                                    Prestations proposées
                                </h2>
                            </div>
                            <span class="kc-label">{{ servicesLabel }}</span>
                        </div>

                        <!-- Version mobile : une carte par prestation. -->
                        <KcCard v-if="services.length" :padded="false" class="md:hidden">
                            <div class="divide-y divide-stone-200">
                                <article v-for="service in services" :key="service.id" class="px-5 py-5">
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0">
                                            <h3 class="font-black text-stone-900">{{ service.nom }}</h3>
                                            <p class="mt-1 inline-flex items-center gap-1.5 text-sm text-stone-500">
                                                <Clock class="h-4 w-4" aria-hidden="true" />
                                                {{ service.duree }}
                                            </p>
                                        </div>
                                        <span class="shrink-0 text-right font-black text-stone-900">
                                            {{ formatCurrency(service.prix) }}
                                        </span>
                                    </div>
                                    <p v-if="service.description" class="mt-2 text-sm leading-6 text-stone-600">
                                        {{ service.description }}
                                    </p>
                                    <div class="mt-3">
                                        <KcBadge :variant="service.type === 'domicile' ? 'amber' : 'rose'">
                                            {{ typeService(service) }}
                                        </KcBadge>
                                    </div>
                                </article>
                            </div>
                        </KcCard>

                        <!-- Version tablette et plus : tableau des prestations. -->
                        <div v-if="services.length" class="hidden md:block">
                            <KcTable dense caption="Prestations proposées par ce professionnel">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Prestation</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Durée</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Lieu</th>
                                        <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-stone-500">Prix</th>
                                    </tr>
                                </template>

                                <tr v-for="service in services" :key="service.id" class="align-top">
                                    <td class="px-4 py-4">
                                        <p class="font-black text-stone-900">{{ service.nom }}</p>
                                        <p v-if="service.description" class="mt-1 max-w-sm text-xs leading-5 text-stone-600">
                                            {{ service.description }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-stone-700">{{ service.duree }}</td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="service.type === 'domicile' ? 'amber' : 'rose'">
                                            {{ typeService(service) }}
                                        </KcBadge>
                                    </td>
                                    <td class="px-4 py-4 text-right text-sm font-black text-stone-900">
                                        {{ formatCurrency(service.prix) }}
                                    </td>
                                </tr>
                            </KcTable>
                        </div>

                        <KcEmptyState
                            v-if="!services.length"
                            title="Aucune prestation publiée"
                            description="Ce professionnel n’a pas encore mis ses prestations en ligne."
                        >
                            <template #icon>
                                <Scissors class="h-4 w-4" aria-hidden="true" />
                            </template>
                            <template #action>
                                <KcButton :href="route('prestataire.services')" variant="primary" size="lg">
                                    Ajouter une prestation
                                </KcButton>
                            </template>
                        </KcEmptyState>
                    </div>
                </section>

                <section class="mt-10">
                    <div class="mb-5 flex flex-wrap items-end justify-between gap-3 border-b border-stone-200 pb-4">
                        <div>
                            <p class="kc-eyebrow">Retours clients</p>
                            <h2 class="mt-2 font-display text-xl font-black leading-tight text-stone-900">
                                Avis sur ce professionnel
                            </h2>
                        </div>
                        <span class="kc-label">{{ avisLabel }}</span>
                    </div>

                    <div v-if="avis.length" class="grid gap-4 md:grid-cols-2">
                        <KcCard v-for="avisItem in avis" :key="avisItem.id">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-black leading-tight text-stone-900">{{ avisItem.auteur }}</p>
                                    <p class="mt-1 text-xs text-stone-500">{{ avisItem.date }}</p>
                                </div>
                                <KcRating
                                    v-if="noteAvis(avisItem) !== null"
                                    :note="noteAvis(avisItem)"
                                    size="sm"
                                    label="Note de l’avis"
                                />
                            </div>

                            <p class="mt-3 text-sm leading-6 text-stone-600">{{ avisItem.commentaire }}</p>
                        </KcCard>
                    </div>

                    <KcEmptyState
                        v-else
                        title="Aucun avis pour le moment"
                        description="Les avis laissés par les clients s’afficheront ici."
                    >
                        <template #icon>
                            <MessageSquare class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </section>

                <section v-if="photos.length" class="mt-10">
                    <div class="mb-5 border-b border-stone-200 pb-4">
                        <p class="kc-eyebrow">En images</p>
                        <h2 class="mt-2 font-display text-xl font-black leading-tight text-stone-900">Le salon</h2>
                    </div>
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                        <figure
                            v-for="(photo, index) in photos"
                            :key="photo"
                            class="aspect-square overflow-hidden rounded-lg border border-stone-200 bg-stone-100 shadow-card"
                        >
                            <img
                                :src="photo"
                                :alt="`Photo ${index + 1} du salon ${props.prestataire?.nom}`"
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
