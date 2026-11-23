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
import KcRating from '@/Components/KcRating.vue';
import { noteNumerique } from '@/utils/note';

const props = defineProps({
    prestataires: Array,
});

const STATUT_VARIANTS = {
    'validé': 'emerald',
    'validée': 'emerald',
    'en attente': 'amber',
    'confirmée': 'rose',
    'terminée': 'emerald',
    'annulée': 'stone',
    'refusé': 'rose',
};

function statutVariant(statut) {
    return STATUT_VARIANTS[String(statut ?? '').trim().toLowerCase()] ?? 'neutral';
}

/**
 * Le backend renvoie la note au format francais ("4,9") ou null.
 */
</script>

<template>
    <Head title="Prestataires" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace administration"
                title="Prestataires"
                subtitle="Le réseau des professionnels KARIM CUT : villes, spécialités et notes clients."
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('admin.dashboard')">
                        <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                        Retour au tableau de bord
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <section aria-label="Annuaire des prestataires">
                    <div
                        v-if="props.prestataires && props.prestataires.length"
                        class="grid gap-5 md:grid-cols-2 xl:grid-cols-3"
                    >
                        <KcCard
                            v-for="prestataire in props.prestataires"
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

                                <KcBadge :variant="statutVariant(prestataire.statut)" dot>
                                    {{ prestataire.statut }}
                                </KcBadge>
                            </div>

                            <div class="mt-5 border-t border-kc-border pt-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="kc-label">Note</span>

                                    <KcRating
                                        v-if="noteNumerique(prestataire.note) !== null"
                                        :note="noteNumerique(prestataire.note)"
                                        :count="prestataire.nombre_avis"
                                        size="sm"
                                        label="Note"
                                    />
                                    <span v-else class="text-sm text-kc-text-subtle">Aucun avis</span>
                                </div>

                                <p v-if="prestataire.quartier" class="mt-3 text-xs text-kc-text-subtle">
                                    {{ prestataire.quartier }}
                                </p>

                                <p v-if="prestataire.inscrit_le" class="mt-1 text-xs text-kc-text-subtle">
                                    Inscrit le {{ prestataire.inscrit_le }}
                                </p>
                            </div>
                        </KcCard>
                    </div>

                    <KcEmptyState
                        v-else
                        title="Aucun prestataire"
                        description="Les professionnels inscrits sur la plateforme apparaîtront ici."
                    >
                        <template #icon>
                            <Store class="h-4 w-4" aria-hidden="true" />
                        </template>
                        <template #action>
                            <KcButton :href="route('admin.dashboard')" variant="primary" size="lg">
                                <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                                Retour au tableau de bord
                            </KcButton>
                        </template>
                    </KcEmptyState>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
