<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Banknote, Check, ClipboardList, Percent, Sparkles, Store, UserCog, Users, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { formatCurrency } from '@/utils/currency';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcInput from '@/Components/KcInput.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcStat from '@/Components/KcStat.vue';
import KcTable from '@/Components/KcTable.vue';
import { pushToast } from '@/utils/toaster';

const props = defineProps({
    stats: Array,
    commissionRate: Number,
    recentPayments: Array,
    pendingProviders: Array,
    recentBookings: Array,
});

const form = useForm({ commission: props.commissionRate });
const busyProvider = ref(null);
const pendingRefusal = ref(null);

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
 * Le champ de saisie renvoie une chaine : on la convertit en nombre
 * pour conserver exactement le meme type que la valeur initiale du formulaire.
 */
const commissionModel = computed({
    get: () => (form.commission === null || form.commission === undefined ? '' : form.commission),
    set: (value) => {
        if (value === '' || value === null || value === undefined) {
            form.commission = '';

            return;
        }

        const parsed = Number(value);

        form.commission = Number.isFinite(parsed) ? parsed : value;
    },
});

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

function updateCommission() {
    form.patch(route('super-admin.commission.update'), {
        preserveScroll: true,
        onSuccess: () => {
            // Le message de succes est affiche par le middleware flash (KcToaster).
        },
        onError: () => {
            // Les erreurs du serveur restent visibles dans le champ du formulaire.
        },
    });
}

function reviewProvider(provider, statut_validation) {
    busyProvider.value = provider.id;

    router.patch(route('super-admin.professionnels.validation', provider.id), { statut_validation }, {
        preserveScroll: true,
        onSuccess: () => {
            pendingRefusal.value = null;
        },
        onError: () => {
                pushToast('error', "La validation du profil professionnel a échoué. Réessayez dans un instant.");
            },
        onFinish: () => {
            busyProvider.value = null;
        },
    });
}

/**
 * Refuser un profil est irreversible : une confirmation explicite est
 * demandee avant l'envoi de la requete.
 */
function requestRefusal(provider) {
    pendingRefusal.value = provider;
}

function cancelRefusal() {
    pendingRefusal.value = null;
}

function confirmRefusal() {
    if (!pendingRefusal.value) {
        return;
    }

    reviewProvider(pendingRefusal.value, 'refuse');
}
</script>

<template>
    <Head title="Espace super administration" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace super administration"
                title="Tableau de bord"
                subtitle="Supervisez la plateforme KARIM CUT : utilisateurs, paiements, commissions et validation des professionnels."
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.utilisateurs')">
                        <Users class="h-4 w-4" aria-hidden="true" />
                        Utilisateurs
                    </KcButton>
                    <KcButton variant="primary" :href="route('super-admin.abonnements')">
                        <Sparkles class="h-4 w-4" aria-hidden="true" />
                        Abonnements
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <section aria-label="Indicateurs de la plateforme" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    <KcStat
                        v-for="(item, index) in props.stats"
                        :key="item.label"
                        :label="item.label"
                        :value="item.value"
                        tone="brand"
                    >
                        <template #icon>
                            <component :is="statIcon(index)" class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </section>

                <section class="grid gap-8 lg:grid-cols-[minmax(0,1.7fr)_minmax(18rem,0.8fr)]">
                    <div class="min-w-0">
                        <div class="mb-4">
                            <p class="kc-eyebrow">Transactions</p>
                            <h2 class="mt-2 text-lg font-black leading-tight text-stone-900">Derniers paiements encaissés</h2>
                            <p class="mt-1 text-sm leading-6 text-stone-600">Transactions réglées enregistrées sur la plateforme.</p>
                        </div>

                        <template v-if="props.recentPayments && props.recentPayments.length">
                            <!-- Version tableau : à partir de md -->
                            <div class="hidden md:block">
                                <KcTable caption="Derniers paiements encaissés">
                                    <template #head>
                                        <tr>
                                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Transaction</th>
                                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Prestataire</th>
                                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Montant</th>
                                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Commission</th>
                                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Date</th>
                                        </tr>
                                    </template>

                                    <tr
                                        v-for="payment in props.recentPayments"
                                        :key="payment.id"
                                        class="align-top transition hover:bg-stone-50"
                                    >
                                        <td class="px-4 py-4">
                                            <p class="text-sm font-bold text-stone-900">{{ payment.reference }}</p>
                                            <p class="mt-1 text-xs text-stone-500">{{ payment.client }} · {{ payment.moyen }}</p>
                                        </td>
                                        <td class="px-4 py-4 text-sm text-stone-700">{{ payment.prestataire }}</td>
                                        <td class="px-4 py-4 text-sm font-bold text-stone-900">{{ montantLabel(payment.montant) }}</td>
                                        <td class="px-4 py-4 text-sm font-bold text-emerald-700">{{ montantLabel(payment.commission) }}</td>
                                        <td class="px-4 py-4 text-sm text-stone-500">{{ payment.date }}</td>
                                    </tr>
                                </KcTable>
                            </div>

                            <!-- Version carte : mobile -->
                            <div class="space-y-4 md:hidden">
                                <article
                                    v-for="payment in props.recentPayments"
                                    :key="payment.id"
                                    class="rounded-lg border border-stone-200 bg-white p-5 shadow-sm"
                                >
                                    <p class="text-base font-black text-stone-900">{{ payment.reference }}</p>
                                    <p class="mt-1 text-xs text-stone-500">{{ payment.client }} · {{ payment.moyen }}</p>

                                    <dl class="mt-4 space-y-2 text-sm leading-6">
                                        <div class="flex items-start justify-between gap-3">
                                            <dt class="kc-label">Prestataire</dt>
                                            <dd class="text-right text-stone-700">{{ payment.prestataire }}</dd>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <dt class="kc-label">Montant</dt>
                                            <dd class="text-right font-black text-stone-900">{{ montantLabel(payment.montant) }}</dd>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <dt class="kc-label">Commission</dt>
                                            <dd class="text-right font-bold text-emerald-700">{{ montantLabel(payment.commission) }}</dd>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <dt class="kc-label">Date</dt>
                                            <dd class="text-right text-stone-500">{{ payment.date }}</dd>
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
                    </div>

                    <div>
                        <div class="mb-4">
                            <p class="kc-eyebrow">Réglage</p>
                            <h2 class="mt-2 text-lg font-black leading-tight text-stone-900">Commission globale</h2>
                            <p class="mt-1 text-sm leading-6 text-stone-600">Appliquée aux prochains paiements enregistrés.</p>
                        </div>

                        <KcCard>
                            <form @submit.prevent="updateCommission">
                                <KcInput
                                    v-model="commissionModel"
                                    id="commission"
                                    type="number"
                                    name="commission"
                                    label="Taux de commission (%)"
                                    hint="Valeur comprise entre 0 et 100."
                                    required
                                    :error="form.errors.commission"
                                />

                                <KcButton
                                    type="submit"
                                    variant="primary"
                                    size="lg"
                                    class="mt-5 w-full"
                                    :loading="form.processing"
                                    :disabled="form.processing"
                                >
                                    {{ form.processing ? 'Enregistrement…' : 'Enregistrer le taux' }}
                                </KcButton>
                            </form>
                        </KcCard>
                    </div>
                </section>

                <section class="grid gap-10 xl:grid-cols-[minmax(0,0.9fr)_minmax(0,1.4fr)]">
                    <div>
                        <div class="mb-4">
                            <p class="kc-eyebrow">Modération</p>
                            <h2 class="mt-2 text-lg font-black leading-tight text-stone-900">Validation des professionnels</h2>
                            <p class="mt-1 text-sm leading-6 text-stone-600">Vérifiez les nouveaux profils avant de les approuver.</p>
                        </div>

                        <KcAlert
                            v-if="pendingRefusal"
                            variant="error"
                            title="Confirmer le refus ?"
                            class="mb-6"
                        >
                            <p>
                                Le profil de {{ pendingRefusal.nom }} sera refusé et ne pourra plus être validé. Cette action est irréversible.
                            </p>
                            <div class="mt-3 flex flex-wrap items-center gap-3">
                                <KcButton
                                    variant="danger"
                                    size="sm"
                                    :loading="busyProvider === pendingRefusal.id"
                                    :disabled="busyProvider !== null"
                                    @click="confirmRefusal"
                                >
                                    Confirmer le refus ?
                                </KcButton>
                                <KcButton
                                    variant="outline"
                                    size="sm"
                                    :disabled="busyProvider !== null"
                                    @click="cancelRefusal"
                                >
                                    Annuler
                                </KcButton>
                            </div>
                        </KcAlert>

                        <div v-if="props.pendingProviders && props.pendingProviders.length" class="space-y-3">
                            <article
                                v-for="provider in props.pendingProviders"
                                :key="provider.id"
                                class="rounded-lg border border-stone-200 bg-white p-4 shadow-sm transition hover:border-rose-200"
                            >
                                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-bold text-stone-900">{{ provider.nom }}</p>
                                        <p class="mt-1 text-xs capitalize text-stone-500">
                                            {{ provider.metier }} · {{ provider.ville ?? '—' }}
                                        </p>
                                        <p class="mt-1 text-xs text-stone-500">{{ provider.email }}</p>
                                    </div>

                                    <div class="flex shrink-0 flex-wrap gap-2">
                                        <KcButton
                                            type="button"
                                            variant="dark"
                                            :loading="busyProvider === provider.id"
                                            :disabled="busyProvider !== null"
                                            @click="reviewProvider(provider, 'valide')"
                                        >
                                            <Check class="h-4 w-4" aria-hidden="true" />
                                            Valider
                                        </KcButton>
                                        <KcButton
                                            type="button"
                                            variant="danger"
                                            :disabled="busyProvider !== null"
                                            @click="requestRefusal(provider)"
                                        >
                                            <X class="h-4 w-4" aria-hidden="true" />
                                            Refuser
                                        </KcButton>
                                    </div>
                                </div>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            title="Aucun profil en attente"
                            description="Tous les professionnels ont été validés ou refusés."
                        >
                            <template #icon>
                                <UserCog class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>
                    </div>

                    <div>
                        <div class="mb-4">
                            <p class="kc-eyebrow">Activité</p>
                            <h2 class="mt-2 text-lg font-black leading-tight text-stone-900">Réservations de la plateforme</h2>
                            <p class="mt-1 text-sm leading-6 text-stone-600">Dernières demandes clients, lieux de rendez-vous et statuts.</p>
                        </div>

                        <template v-if="props.recentBookings && props.recentBookings.length">
                            <!-- Version tableau : à partir de md -->
                            <div class="hidden md:block">
                                <KcTable caption="Réservations de la plateforme">
                                    <template #head>
                                        <tr>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Client / prestataire</th>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Prestation</th>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Lieu / date</th>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Montant</th>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Statut</th>
                                        </tr>
                                    </template>

                                    <tr
                                        v-for="booking in props.recentBookings"
                                        :key="booking.id"
                                        class="align-top transition hover:bg-stone-50"
                                    >
                                        <td class="px-3 py-4">
                                            <p class="text-sm font-bold text-stone-900">{{ booking.client }}</p>
                                            <p class="mt-1 text-xs text-stone-500">{{ booking.prestataire }}</p>
                                        </td>
                                        <td class="px-3 py-4 text-sm text-stone-700">{{ booking.service }}</td>
                                        <td class="px-3 py-4">
                                            <p class="text-sm capitalize text-stone-700">{{ lieuLabel(booking.lieu) }}</p>
                                            <p class="mt-1 text-xs text-stone-500">{{ booking.date }}</p>
                                        </td>
                                        <td class="px-3 py-4 text-sm font-bold text-stone-900">{{ montantLabel(booking.montant) }}</td>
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
                                    class="rounded-lg border border-stone-200 bg-white p-5 shadow-sm"
                                >
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-base font-black text-stone-900">{{ booking.client }}</p>
                                            <p class="mt-1 text-xs text-stone-500">{{ booking.prestataire }}</p>
                                        </div>

                                        <KcBadge :variant="statutVariant(booking.statut)" dot>
                                            {{ booking.statut_libelle ?? statutLabel(booking.statut) }}
                                        </KcBadge>
                                    </div>

                                    <dl class="mt-4 space-y-2 text-sm leading-6">
                                        <div class="flex items-start justify-between gap-3">
                                            <dt class="kc-label">Prestation</dt>
                                            <dd class="text-right text-stone-700">{{ booking.service }}</dd>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <dt class="kc-label">Lieu</dt>
                                            <dd class="text-right text-stone-700">{{ lieuLabel(booking.lieu) }}</dd>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <dt class="kc-label">Date</dt>
                                            <dd class="text-right text-stone-500">{{ booking.date }}</dd>
                                        </div>
                                        <div class="flex items-start justify-between gap-3">
                                            <dt class="kc-label">Montant</dt>
                                            <dd class="text-right font-black text-stone-900">{{ montantLabel(booking.montant) }}</dd>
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
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
