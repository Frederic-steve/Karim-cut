<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { CalendarClock, MessageCircle, ReceiptText } from 'lucide-vue-next';
import { formatCurrency } from '@/utils/currency';
import KcBadge from '@/Components/KcBadge.vue';
import KcBreadcrumb from '@/Components/KcBreadcrumb.vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcTable from '@/Components/KcTable.vue';

const props = defineProps({
    commandes: Array,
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
    <Head title="Mes commandes" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace client"
                title="Mes commandes"
                subtitle="Suivez chaque prestation demandée : date, montant et état de traitement."
            >
                <template #actions>
                    <KcButton :href="route('client.messagerie')" variant="primary">
                        <MessageCircle class="h-4 w-4" aria-hidden="true" />
                        Messagerie
                    </KcButton>
                    <KcButton :href="route('client.dashboard')" variant="outline">
                        Retour
                    </KcButton>
                </template>

                <KcBreadcrumb
                    class="mt-4"
                    :items="[
                        { label: 'Mon espace', href: route('client.dashboard') },
                        { label: 'Mes commandes' },
                    ]"
                />
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <div v-if="props.commandes && props.commandes.length">
                    <!-- Version tableau : à partir de md -->
                    <div class="hidden md:block">
                        <KcTable caption="Liste de vos réservations">
                            <template #head>
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">
                                        Professionnel
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">
                                        Prestation
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">
                                        Date
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">
                                        Statut
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">
                                        Montant
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-stone-500">
                                        Action
                                    </th>
                                </tr>
                            </template>

                            <tr v-for="commande in props.commandes" :key="commande.id">
                                <td class="px-4 py-4 text-sm font-bold text-stone-900">
                                    {{ commande.prestataire }}
                                </td>
                                <td class="px-4 py-4 text-sm leading-6 text-stone-600">
                                    {{ commande.service }}
                                </td>
                                <td class="px-4 py-4 text-sm text-stone-500">
                                    {{ commande.date }}
                                </td>
                                <td class="px-4 py-4">
                                    <KcBadge :variant="statutVariant(commande.statut)" dot>
                                        {{ statutLabel(commande.statut) }}
                                    </KcBadge>
                                </td>
                                <td class="px-4 py-4 text-sm font-black text-stone-900">
                                    {{ montantLabel(commande.montant) }}
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <KcButton
                                        :href="route('client.messagerie.show', commande.id)"
                                        variant="outline"
                                        size="sm"
                                    >
                                        <MessageCircle class="h-4 w-4" aria-hidden="true" />
                                        Écrire
                                    </KcButton>
                                </td>
                            </tr>
                        </KcTable>
                    </div>

                    <!-- Version carte : mobile -->
                    <div class="space-y-4 md:hidden">
                        <article
                            v-for="commande in props.commandes"
                            :key="commande.id"
                            class="rounded-lg border border-stone-200 bg-white p-5 shadow-sm"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-base font-black text-stone-900">{{ commande.prestataire }}</h2>
                                <KcBadge :variant="statutVariant(commande.statut)" dot>
                                    {{ statutLabel(commande.statut) }}
                                </KcBadge>
                            </div>

                            <p class="mt-2 inline-flex flex-wrap items-center gap-1.5 text-sm text-stone-500">
                                <CalendarClock class="h-4 w-4" aria-hidden="true" />
                                {{ commande.service }} • {{ commande.date }}
                            </p>

                            <p class="mt-3 inline-flex items-center gap-2 text-base font-black text-stone-900">
                                <ReceiptText class="h-4 w-4 text-stone-500" aria-hidden="true" />
                                {{ montantLabel(commande.montant) }}
                            </p>

                            <div class="mt-4">
                                <KcButton
                                    :href="route('client.messagerie.show', commande.id)"
                                    variant="outline"
                                    size="sm"
                                >
                                    <MessageCircle class="h-4 w-4" aria-hidden="true" />
                                    Écrire
                                </KcButton>
                            </div>
                        </article>
                    </div>
                </div>

                <KcEmptyState
                    v-else
                    title="Aucune commande"
                    description="Vos demandes de rendez-vous apparaîtront ici avec leur date, leur montant et leur statut."
                >
                    <template #icon>
                        <CalendarClock class="h-4 w-4" aria-hidden="true" />
                    </template>
                    <template #action>
                        <KcButton :href="route('client.recherche')" variant="primary" size="lg">
                            Trouver un professionnel
                        </KcButton>
                    </template>
                </KcEmptyState>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
