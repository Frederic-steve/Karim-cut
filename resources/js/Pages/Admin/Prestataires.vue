<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { LayoutDashboard, MapPin, Store } from 'lucide-vue-next';
import KcAvatar from '@/Components/KcAvatar.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcRating from '@/Components/KcRating.vue';
import { noteNumerique } from '@/utils/note';
import { t } from '@/utils/i18n';
import { statutLabel, statutVariant } from '@/utils/statut';

const props = defineProps({
    /** Paginateur serialise par Inertia : elements dans `data`, liens dans `links`. */
    prestataires: Object,
});

/**
 * Libelles produits par le serveur (metier du professionnel).
 *
 * Les controleurs produisent le libelle deja traduit, dans la langue
 * active : la page l'affiche tel quel.
 */
</script>

<template>
    <Head :title="t('pages.admin.prestataires.page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.admin.eyebrow')"
                :title="t('pages.admin.prestataires.title')"
                :subtitle="t('pages.admin.prestataires.subtitle')"
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('admin.dashboard')">
                        <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.admin.prestataires.action_back') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <section :aria-label="t('pages.admin.prestataires.aria_directory')">
                    <div
                        v-if="props.prestataires?.data?.length"
                        class="grid gap-5 md:grid-cols-2 xl:grid-cols-3"
                    >
                        <KcCard
                            v-for="prestataire in props.prestataires.data"
                            :key="prestataire.id ?? prestataire.nom"
                            class="flex flex-col"
                        >
                            <div class="flex items-start gap-3">
                                <KcAvatar :name="prestataire.nom" size="lg" />

                                <div class="min-w-0 flex-1">
                                    <h2 class="truncate text-base font-black leading-tight text-kc-text">
                                        {{ prestataire.nom }}
                                    </h2>

                                    <p class="mt-1 inline-flex items-center gap-1.5 text-sm leading-6 text-kc-text-subtle">
                                        <MapPin class="h-4 w-4 shrink-0" aria-hidden="true" />
                                        {{ prestataire.ville }}
                                    </p>

                                    <p class="mt-0.5 text-sm leading-6 text-kc-text-subtle">{{ prestataire.type }}</p>
                                </div>

                                <KcBadge :variant="statutVariant(prestataire.statut_brut, 'validation')" dot>
                                    {{ statutLabel(prestataire.statut_brut, 'validation') }}
                                </KcBadge>
                            </div>

                            <div class="mt-5 border-t border-kc-border pt-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="kc-label">{{ t('rating.label') }}</span>

                                    <KcRating
                                        v-if="noteNumerique(prestataire.note) !== null"
                                        :note="noteNumerique(prestataire.note)"
                                        :count="prestataire.nombre_avis"
                                        size="sm"
                                        :label="t('rating.label')"
                                    />
                                    <span v-else class="text-sm text-kc-text-subtle">
                                        {{ t('pages.admin.prestataires.no_review') }}
                                    </span>
                                </div>

                                <p v-if="prestataire.quartier" class="mt-3 text-xs text-kc-text-subtle">
                                    {{ prestataire.quartier }}
                                </p>

                                <p v-if="prestataire.inscrit_le" class="mt-1 text-xs text-kc-text-subtle">
                                    {{ t('pages.admin.prestataires.registered_on', { date: prestataire.inscrit_le }) }}
                                </p>
                            </div>
                        </KcCard>
                    </div>

                    <KcEmptyState
                        v-else
                        :title="t('pages.admin.prestataires.empty_title')"
                        :description="t('pages.admin.prestataires.empty_description')"
                    >
                        <template #icon>
                            <Store class="h-4 w-4" aria-hidden="true" />
                        </template>
                        <template #action>
                            <KcButton :href="route('admin.dashboard')" variant="primary" size="lg">
                                <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                                {{ t('pages.admin.prestataires.action_back') }}
                            </KcButton>
                        </template>
                    </KcEmptyState>

                    <KcPagination
                        v-if="props.prestataires?.data?.length"
                        class="mt-8"
                        :paginator="props.prestataires"
                    />
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
