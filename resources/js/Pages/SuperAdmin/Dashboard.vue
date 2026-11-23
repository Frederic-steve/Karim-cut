<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import {
    ArrowRight,
    Banknote,
    ClipboardList,
    Eye,
    LayoutDashboard,
    Percent,
    Settings,
    Sparkles,
    Store,
    UserCog,
    Users,
} from 'lucide-vue-next';
import { formatCurrency } from '@/utils/currency';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcStat from '@/Components/KcStat.vue';
import KcTable from '@/Components/KcTable.vue';

const props = defineProps({
    stats: Array,
    commissionRate: Number,
    recentPayments: Array,
    pendingProviders: Array,
    recentBookings: Array,
    reglages: Object,
});

const STATUT_LABELS = {
    en_attente: 'En attente',
    confirmee: 'Confirmée',
    confirme: 'Confirmé',
    en_cours: 'En cours',
    terminee: 'Terminée',
    completed: 'Terminée',
    annulee: 'Annulée',
    cancelled: 'Annulée',
    paye: 'Payé',
    payee: 'Payée',
};

const STATUT_VARIANTS = {
    en_attente: 'amber',
    confirmee: 'rose',
    confirme: 'rose',
    en_cours: 'rose',
    terminee: 'emerald',
    completed: 'emerald',
    annulee: 'stone',
    cancelled: 'stone',
    paye: 'emerald',
    payee: 'emerald',
};

function statutLabel(statut) {
    return STATUT_LABELS[statut] ?? statut;
}

function statutVariant(statut) {
    return STATUT_VARIANTS[statut] ?? 'neutral';
}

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

function lieuLabel(lieu) {
    return String(lieu ?? '').toLowerCase() === 'domicile' ? 'À domicile' : 'Au salon';
}

/**
 * Icone d'illustration associee a une statistique (decorative).
 */
function statIcon(index) {
    return [Users, Store, UserCog, ClipboardList, Banknote, Percent][index] ?? Users;
}
</script>

<template>
    <Head title="Espace super administration" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace super administration"
                title="Tableau de bord"
                subtitle="Supervisez la plateforme KARIM CUT : professionnels à vérifier, paiements, commissions et réglages."
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.professionnels.index')">
                        <Store class="h-4 w-4" aria-hidden="true" />
                        Professionnels
                    </KcButton>
                    <KcButton variant="outline" :href="route('super-admin.paiements')">
                        <Banknote class="h-4 w-4" aria-hidden="true" />
                        Paiements
                    </KcButton>
                    <KcButton variant="primary" :href="route('super-admin.reglages')">
                        <Settings class="h-4 w-4" aria-hidden="true" />
                        Réglages
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <!-- 1. Indicateurs -->
                <section aria-label="Indicateurs de la plateforme" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    <KcStat
                        v-for="(item, index) in props.stats"
                        :key="item.label"
                        :label="item.label"
                        :value="item.value"
                        :tone="item.tone ?? 'brand'"
                    >
                        <template #icon>
                            <component :is="statIcon(index)" class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </section>

                <!-- 2. Action requise + finances -->
                <section class="grid gap-8 lg:grid-cols-[minmax(0,1.5fr)_minmax(19rem,0.85fr)]">
                    <div class="min-w-0">
                        <div class="mb-4">
                            <p class="kc-eyebrow">Modération</p>
                            <h2 class="mt-2 text-lg font-black leading-tight text-kc-text">Profils à vérifier</h2>
                            <p class="mt-1 text-sm leading-6 text-kc-text-muted">
                                Consultez la fiche complète du professionnel avant de valider son profil.
                            </p>
                        </div>

                        <template v-if="props.pendingProviders && props.pendingProviders.length">
                            <div class="space-y-3">
                                <article
                                    v-for="provider in props.pendingProviders"
                                    :key="provider.id"
                                    class="rounded-lg border border-kc-border bg-kc-surface p-4 shadow-sm transition hover:border-kc-accent-border"
                                >
                                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-kc-text">{{ provider.nom }}</p>
                                            <p class="mt-1 text-xs capitalize text-kc-text-subtle">
                                                {{ provider.metier }} · {{ provider.ville ?? 'Ville non renseignée' }}
                                            </p>
                                            <p class="mt-1 break-all text-xs text-kc-text-subtle">{{ provider.email }}</p>
                                        </div>

                                        <KcButton
                                            type="button"
                                            variant="dark"
                                            size="sm"
                                            :href="route('super-admin.professionnels.show', provider.id)"
                                        >
                                            <Eye class="h-4 w-4" aria-hidden="true" />
                                            Consulter la fiche
                                        </KcButton>
                                    </div>
                                </article>
                            </div>
                        </template>

                        <KcEmptyState
                            v-else
                            title="Aucun profil en attente"
                            description="Tous les professionnels ont été validés ou refusés."
                        >
                            <template #icon>
                                <UserCog class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>

                        <div class="mt-5">
                            <KcButton variant="ghost" :href="route('super-admin.professionnels.index')">
                                Tous les professionnels
                                <ArrowRight class="h-4 w-4" aria-hidden="true" />
                            </KcButton>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <KcCard title="Commission plateforme" subtitle="Taux appliqué aux prochains paiements.">
                            <p class="font-display text-4xl font-semibold leading-none tracking-tight text-kc-accent-strong">
                                {{ props.commissionRate }}<span class="text-2xl"> %</span>
                            </p>

                            <p class="mt-3 text-sm leading-6 text-kc-text-muted">
                                Le taux est modifiable dans les réglages de la plateforme.
                            </p>

                            <KcButton variant="outline" size="sm" class="mt-4" :href="route('super-admin.reglages')">
                                <Percent class="h-4 w-4" aria-hidden="true" />
                                Modifier le taux
                            </KcButton>
                        </KcCard>

                        <KcCard title="Coordonnées de collecte" subtitle="Comptes Mobile Money de la plateforme.">
                            <dl class="space-y-3 text-sm leading-6">
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="kc-label">Orange Money</dt>
                                    <dd class="text-right font-bold text-kc-text">
                                        {{ props.reglages?.numero_orange_money ?? 'Non configuré' }}
                                    </dd>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="kc-label">MTN MoMo</dt>
                                    <dd class="text-right font-bold text-kc-text">
                                        {{ props.reglages?.numero_mtn_momo ?? 'Non configuré' }}
                                    </dd>
                                </div>
                            </dl>

                            <KcButton variant="outline" size="sm" class="mt-4" :href="route('super-admin.reglages')">
                                <Settings class="h-4 w-4" aria-hidden="true" />
                                Ouvrir les réglages
                            </KcButton>
                        </KcCard>
                    </div>
                </section>

                <!-- 3. Transactions -->
                <section>
                    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="kc-eyebrow">Transactions</p>
                            <h2 class="mt-2 text-lg font-black leading-tight text-kc-text">Derniers paiements encaissés</h2>
                            <p class="mt-1 text-sm leading-6 text-kc-text-muted">Transactions réglées enregistrées sur la plateforme.</p>
                        </div>

                        <KcButton variant="ghost" size="sm" :href="route('super-admin.paiements')">
                            Tous les paiements
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </KcButton>
                    </div>

                    <template v-if="props.recentPayments && props.recentPayments.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable caption="Derniers paiements encaissés">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Transaction</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Prestataire</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Montant</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Commission</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Date</th>
                                    </tr>
                                </template>

                                <tr
                                    v-for="payment in props.recentPayments"
                                    :key="payment.id"
                                    class="align-top transition hover:bg-kc-surface-2"
                                >
                                    <td class="px-4 py-4">
                                        <p class="text-sm font-bold text-kc-text">{{ payment.reference }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ payment.client }} · {{ payment.moyen }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-body">{{ payment.prestataire }}</td>
                                    <td class="px-4 py-4 text-sm font-bold text-kc-text">{{ montantLabel(payment.montant) }}</td>
                                    <td class="px-4 py-4 text-sm font-bold text-kc-success">{{ montantLabel(payment.commission) }}</td>
                                    <td class="px-4 py-4 text-sm text-kc-text-subtle">{{ payment.date }}</td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="space-y-4 md:hidden">
                            <article
                                v-for="payment in props.recentPayments"
                                :key="payment.id"
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <p class="text-base font-black text-kc-text">{{ payment.reference }}</p>
                                <p class="mt-1 text-xs text-kc-text-subtle">{{ payment.client }} · {{ payment.moyen }}</p>

                                <dl class="mt-4 space-y-2 text-sm leading-6">
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Prestataire</dt>
                                        <dd class="text-right text-kc-text-body">{{ payment.prestataire }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Montant</dt>
                                        <dd class="text-right font-black text-kc-text">{{ montantLabel(payment.montant) }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Commission</dt>
                                        <dd class="text-right font-bold text-kc-success">{{ montantLabel(payment.commission) }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Date</dt>
                                        <dd class="text-right text-kc-text-subtle">{{ payment.date }}</dd>
                                    </div>
                                </dl>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        title="Aucun paiement encaissé"
                        description="Les transactions réglées sur la plateforme apparaîtront dans ce tableau."
                    >
                        <template #icon>
                            <Banknote class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </section>

                <!-- 4. Activité -->
                <section>
                    <div class="mb-4">
                        <p class="kc-eyebrow">Activité</p>
                        <h2 class="mt-2 text-lg font-black leading-tight text-kc-text">Réservations de la plateforme</h2>
                        <p class="mt-1 text-sm leading-6 text-kc-text-muted">Dernières demandes clients, lieux de rendez-vous et statuts.</p>
                    </div>

                    <template v-if="props.recentBookings && props.recentBookings.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable caption="Réservations de la plateforme">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Client / prestataire</th>
                                        <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Prestation</th>
                                        <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Lieu / date</th>
                                        <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Montant</th>
                                        <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Statut</th>
                                    </tr>
                                </template>

                                <tr
                                    v-for="booking in props.recentBookings"
                                    :key="booking.id"
                                    class="align-top transition hover:bg-kc-surface-2"
                                >
                                    <td class="px-3 py-4">
                                        <p class="text-sm font-bold text-kc-text">{{ booking.client }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ booking.prestataire }}</p>
                                    </td>
                                    <td class="px-3 py-4 text-sm text-kc-text-body">{{ booking.service }}</td>
                                    <td class="px-3 py-4">
                                        <p class="text-sm capitalize text-kc-text-body">{{ lieuLabel(booking.lieu) }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ booking.date }}</p>
                                    </td>
                                    <td class="px-3 py-4 text-sm font-bold text-kc-text">{{ montantLabel(booking.montant) }}</td>
                                    <td class="px-3 py-4">
                                        <KcBadge :variant="statutVariant(booking.statut)" dot>
                                            {{ booking.statut_libelle ?? statutLabel(booking.statut) }}
                                        </KcBadge>
                                    </td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="space-y-4 md:hidden">
                            <article
                                v-for="booking in props.recentBookings"
                                :key="booking.id"
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-base font-black text-kc-text">{{ booking.client }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ booking.prestataire }}</p>
                                    </div>

                                    <KcBadge :variant="statutVariant(booking.statut)" dot>
                                        {{ booking.statut_libelle ?? statutLabel(booking.statut) }}
                                    </KcBadge>
                                </div>

                                <dl class="mt-4 space-y-2 text-sm leading-6">
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Prestation</dt>
                                        <dd class="text-right text-kc-text-body">{{ booking.service }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Lieu</dt>
                                        <dd class="text-right text-kc-text-body">{{ lieuLabel(booking.lieu) }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Date</dt>
                                        <dd class="text-right text-kc-text-subtle">{{ booking.date }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Montant</dt>
                                        <dd class="text-right font-black text-kc-text">{{ montantLabel(booking.montant) }}</dd>
                                    </div>
                                </dl>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        title="Aucune réservation"
                        description="Les demandes clients enregistrées sur la plateforme apparaîtront ici."
                    >
                        <template #icon>
                            <Sparkles class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
