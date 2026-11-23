<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Banknote, CalendarClock, Store, UserCog, Users } from 'lucide-vue-next';
import { formatCurrency } from '@/utils/currency';
import KcAvatar from '@/Components/KcAvatar.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcRating from '@/Components/KcRating.vue';
import KcStat from '@/Components/KcStat.vue';
import { noteNumerique } from '@/utils/note';

const props = defineProps({
    stats: Array,
    prestataires: Array,
    recentOrders: Array,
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

/**
 * Le backend renvoie deja un montant formate ("12 000 FCFA") :
 * on le normalise avec l'utilitaire de devise pour un affichage homogene.
 */
function montantLabel(montant) {
    if (montant === null || montant === undefined || montant === '') {
        return '—';
    }

    if (typeof montant === 'number') {
        return formatCurrency(montant);
    }

    const chiffres = String(montant).replace(/[^\d,.-]/g, '').replace(/\s/g, '').replace(',', '.');

    if (chiffres === '') {
        return '—';
    }

    const valeur = Number(chiffres);

    return Number.isFinite(valeur) ? formatCurrency(valeur) : String(montant);
}

/**
 * Icone d'illustration associee a une statistique (decorative).
 */
function statIcon(label) {
    const texte = String(label ?? '').toLowerCase();

    if (texte.includes('client')) {
        return Users;
    }

    if (texte.includes('chiffre') || texte.includes('encaissé')) {
        return Banknote;
    }

    if (texte.includes('fiche') || texte.includes('valider')) {
        return UserCog;
    }

    if (texte.includes('réservation')) {
        return CalendarClock;
    }

    return Store;
}
</script>

<template>
    <Head title="Espace administration" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace administration"
                title="Tableau de bord"
                subtitle="Pilotez l'activité KARIM CUT : prestataires, commandes et chiffre d'affaires mensuel."
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('admin.prestataires')">
                        <Store class="h-4 w-4" aria-hidden="true" />
                        Prestataires
                    </KcButton>
                    <KcButton variant="primary" :href="route('admin.commandes')">
                        <CalendarClock class="h-4 w-4" aria-hidden="true" />
                        Commandes
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <section class="grid gap-5 md:grid-cols-2 xl:grid-cols-3" aria-label="Indicateurs clés">
                    <KcStat
                        v-for="item in props.stats"
                        :key="item.label"
                        :label="item.label"
                        :value="item.value"
                        tone="brand"
                    >
                        <template #icon>
                            <component :is="statIcon(item.label)" class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </section>

                <section class="mt-10 grid gap-6 lg:grid-cols-2">
                    <KcCard>
                        <template #header>
                            <div class="flex w-full flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-black leading-tight text-kc-text">Prestataires à valider</h2>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">Les profils en attente d'approbation</p>
                                </div>
                                <KcButton :href="route('admin.prestataires')" variant="ghost" size="sm">
                                    Voir tout
                                </KcButton>
                            </div>
                        </template>

                        <div v-if="props.prestataires && props.prestataires.length" class="space-y-3">
                            <article
                                v-for="prestataire in props.prestataires"
                                :key="prestataire.id ?? prestataire.nom"
                                class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-kc-border p-4 transition hover:border-kc-accent-border"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <KcAvatar :name="prestataire.nom" size="sm" />

                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-kc-text">{{ prestataire.nom }}</p>
                                        <p class="mt-1 text-sm leading-6 text-kc-text-subtle">
                                            {{ prestataire.ville }} • {{ prestataire.type }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <KcRating
                                        v-if="noteNumerique(prestataire.note) !== null"
                                        :note="noteNumerique(prestataire.note)"
                                        :count="prestataire.nombre_avis"
                                        size="sm"
                                        label="Note"
                                    />
                                    <p v-else class="text-xs text-kc-text-subtle">Aucun avis</p>

                                    <KcBadge :variant="statutVariant(prestataire.statut)" dot>
                                        {{ prestataire.statut }}
                                    </KcBadge>
                                </div>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            title="Aucun prestataire à valider"
                            description="Tous les profils professionnels ont déjà été examinés."
                        >
                            <template #icon>
                                <Store class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>
                    </KcCard>

                    <KcCard>
                        <template #header>
                            <div class="flex w-full flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-black leading-tight text-kc-text">Réservations récentes</h2>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">Les dernières commandes enregistrées</p>
                                </div>
                                <KcButton :href="route('admin.commandes')" variant="ghost" size="sm">
                                    Tout voir
                                </KcButton>
                            </div>
                        </template>

                        <div v-if="props.recentOrders && props.recentOrders.length" class="space-y-3">
                            <article
                                v-for="order in props.recentOrders"
                                :key="order.id ?? order.client + order.service"
                                class="rounded-lg border border-kc-border p-4 transition hover:border-kc-accent-border"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <p class="text-sm font-bold text-kc-text">{{ order.client }}</p>
                                    <KcBadge :variant="statutVariant(order.statut)" dot>
                                        {{ order.statut }}
                                    </KcBadge>
                                </div>

                                <p class="mt-2 text-sm leading-6 text-kc-text-muted">{{ order.service }} • {{ order.prestataire }}</p>

                                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-kc-text-subtle">
                                    <p v-if="order.date">{{ order.date }}</p>
                                    <p class="text-sm font-black text-kc-text">{{ montantLabel(order.montant) }}</p>
                                </div>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            title="Aucune réservation récente"
                            description="Les nouvelles commandes clients apparaîtront ici automatiquement."
                        >
                            <template #icon>
                                <CalendarClock class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>
                    </KcCard>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
