<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Bell, CalendarClock, MessageCircle, ReceiptText, Search, Star, Store } from 'lucide-vue-next';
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
    commandes: Array,
    prestataires: Array,
    notifications: Array,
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
 * Le backend renvoie la note au format francais ("4,9") ou null.
 * On la convertit en nombre, et null reste null (aucune note).
 */

/**
 * Icone d'illustration associee a une statistique (decorative).
 */
function statIcon(label) {
    const texte = String(label ?? '').toLowerCase();

    if (texte.includes('réservation') || texte.includes('commande')) {
        return CalendarClock;
    }

    if (texte.includes('notification')) {
        return Bell;
    }

    if (texte.includes('professionnel')) {
        return Store;
    }

    return ReceiptText;
}

/**
 * Le backend renvoie deja un montant formate ("12 000 FCFA").
 * On le normalise avec l'utilitaire de devise pour garder un affichage homogene.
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
</script>

<template>
    <Head title="Mon espace client" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace client"
                title="Bienvenue dans votre espace client"
                subtitle="Retrouvez vos réservations, vos paiements et les professionnels KARIM CUT près de chez vous."
            >
                <template #actions>
                    <KcButton :href="route('client.recherche')" variant="primary">
                        <Search class="h-4 w-4" aria-hidden="true" />
                        Rechercher
                    </KcButton>
                    <KcButton :href="route('client.commandes')" variant="outline">
                        <CalendarClock class="h-4 w-4" aria-hidden="true" />
                        Mes commandes
                    </KcButton>
                    <KcButton :href="route('client.messagerie')" variant="outline">
                        <MessageCircle class="h-4 w-4" aria-hidden="true" />
                        Messagerie
                    </KcButton>
                    <KcButton :href="route('client.avis')" variant="outline">
                        <Star class="h-4 w-4" aria-hidden="true" />
                        Mes avis
                    </KcButton>
                    <KcButton :href="route('client.paiements')" variant="outline">
                        <ReceiptText class="h-4 w-4" aria-hidden="true" />
                        Paiements
                    </KcButton>
                    <KcButton :href="route('notifications.index')" variant="outline">
                        <Bell class="h-4 w-4" aria-hidden="true" />
                        Notifications
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <div v-if="props.stats && props.stats.length" class="grid gap-5 md:grid-cols-3">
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
                </div>

                <div class="mt-10 grid gap-6 lg:grid-cols-2">
                    <KcCard>
                        <template #header>
                            <div class="flex w-full flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-black leading-tight text-kc-text">Notifications récentes</h2>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">Les dernières infos de vos prestataires</p>
                                </div>
                                <KcButton :href="route('notifications.index')" variant="ghost" size="sm">
                                    Voir tout
                                </KcButton>
                            </div>
                        </template>

                        <div v-if="props.notifications && props.notifications.length" class="space-y-3">
                            <article
                                v-for="notification in props.notifications"
                                :key="notification.id"
                                class="rounded-lg border border-kc-border bg-kc-surface-2 p-4"
                            >
                                <p class="text-sm font-bold text-kc-text">{{ notification.title }}</p>
                                <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ notification.message }}</p>
                                <p class="mt-2 text-xs text-kc-text-subtle">{{ notification.created_at }}</p>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            title="Aucune notification"
                            description="Vous serez alerté dès qu'un prestataire répond à une de vos demandes."
                        >
                            <template #icon>
                                <Bell class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>
                    </KcCard>

                    <KcCard>
                        <template #header>
                            <div class="flex w-full flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-black leading-tight text-kc-text">Mes prochaines réservations</h2>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">Vos rendez-vous à venir</p>
                                </div>
                                <KcButton :href="route('client.commandes')" variant="ghost" size="sm">
                                    Voir tout
                                </KcButton>
                            </div>
                        </template>

                        <div v-if="props.commandes && props.commandes.length" class="space-y-3">
                            <article
                                v-for="commande in props.commandes"
                                :key="commande.id"
                                class="rounded-lg border border-kc-border p-4"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-bold text-kc-text">{{ commande.prestataire }}</p>
                                    <KcBadge :variant="statutVariant(commande.statut)" dot>
                                        {{ statutLabel(commande.statut) }}
                                    </KcBadge>
                                </div>
                                <p class="mt-2 text-sm leading-6 text-kc-text-muted">{{ commande.service }} • {{ commande.date }}</p>
                                <p class="mt-2 text-sm font-black text-kc-text">{{ montantLabel(commande.montant) }}</p>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            title="Aucune réservation"
                            description="Parcourez le réseau KARIM CUT et demandez votre premier rendez-vous."
                        >
                            <template #icon>
                                <CalendarClock class="h-4 w-4" aria-hidden="true" />
                            </template>
                            <template #action>
                                <KcButton :href="route('client.recherche')" variant="primary">
                                    <Search class="h-4 w-4" aria-hidden="true" />
                                    Trouver un professionnel
                                </KcButton>
                            </template>
                        </KcEmptyState>
                    </KcCard>

                    <KcCard
                        title="Prestataires recommandés"
                        subtitle="Des professionnels validés par KARIM CUT"
                        class="lg:col-span-2"
                    >
                        <div v-if="props.prestataires && props.prestataires.length" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            <article
                                v-for="prestataire in props.prestataires"
                                :key="prestataire.id"
                                class="rounded-lg border border-kc-border p-4 transition hover:border-kc-accent-border"
                            >
                                <div class="flex items-start gap-3">
                                    <KcAvatar :name="prestataire.nom" :src="prestataire.photo_vitrine" size="sm" />

                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-bold text-kc-text">{{ prestataire.nom }}</p>
                                        <p class="mt-1 inline-flex items-center gap-1.5 text-sm text-kc-text-subtle">
                                            <Store class="h-4 w-4" aria-hidden="true" />
                                            {{ prestataire.ville }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <KcRating
                                        v-if="noteNumerique(prestataire.note) !== null"
                                        :note="noteNumerique(prestataire.note)"
                                        :count="prestataire.nombre_avis"
                                        size="sm"
                                        label="Note"
                                    />
                                    <p v-else class="text-sm text-kc-text-subtle">
                                        Aucun avis pour le moment
                                    </p>
                                </div>

                                <div class="mt-3 flex flex-wrap gap-2">
                                    <KcBadge
                                        v-for="service in prestataire.services"
                                        :key="service.nom"
                                        variant="neutral"
                                    >
                                        {{ service.nom }} — {{ formatCurrency(service.prix) }}
                                    </KcBadge>
                                </div>

                                <div class="mt-4">
                                    <KcButton
                                        :href="route('client.prestataire.show', prestataire.id)"
                                        variant="ghost"
                                        size="sm"
                                    >
                                        Voir le profil
                                    </KcButton>
                                </div>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            title="Aucun professionnel"
                            description="Les profils validés apparaîtront ici avec leurs prestations et leurs tarifs."
                        >
                            <template #icon>
                                <Store class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>
                    </KcCard>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
