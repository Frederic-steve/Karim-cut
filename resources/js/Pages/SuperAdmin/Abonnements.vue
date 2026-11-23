<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { BadgeCheck, LayoutDashboard, Sparkles, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { formatCurrency } from '@/utils/currency';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcStat from '@/Components/KcStat.vue';
import KcTable from '@/Components/KcTable.vue';
import { pushToast } from '@/utils/toaster';

const props = defineProps({
    summary: Object,
    abonnements: Array,
});

const busyId = ref(null);
const pendingRefusal = ref(null);

const STATUT_LABELS = {
    actif: 'Actif',
    en_attente: 'En attente',
    refuse: 'Refusé',
    expire: 'Expiré',
};

const STATUT_VARIANTS = {
    actif: 'emerald',
    en_attente: 'amber',
    refuse: 'rose',
    expire: 'stone',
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

/**
 * Les libelles de formules proviennent de la configuration serveur
 * (config/abonnements.php) : on regroupe les abonnements par formule.
 */
const formules = computed(() => {
    const regroupement = new Map();

    for (const abonnement of props.abonnements ?? []) {
        const nom = abonnement.offre ?? '—';

        if (!regroupement.has(nom)) {
            regroupement.set(nom, { nom, total: 0, actifs: 0, en_attente: 0, refuse: 0, expire: 0 });
        }

        const entree = regroupement.get(nom);

        entree.total += 1;

        if (abonnement.statut === 'actif') {
            entree.actifs += 1;
        } else if (abonnement.statut === 'en_attente') {
            entree.en_attente += 1;
        } else if (abonnement.statut === 'refuse') {
            entree.refuse += 1;
        } else if (abonnement.statut === 'expire') {
            entree.expire += 1;
        }
    }

    return Array.from(regroupement.values()).sort((a, b) => b.actifs - a.actifs || b.total - a.total);
});

/**
 * Statut d'une formule, deduit des abonnements qui lui appartiennent.
 */
function formuleStatut(formule) {
    if (formule.actifs > 0) {
        return { label: 'Actif', variant: 'emerald' };
    }

    if (formule.en_attente > 0) {
        return { label: 'En attente', variant: 'amber' };
    }

    if (formule.refuse > 0) {
        return { label: 'Refusé', variant: 'rose' };
    }

    return { label: 'Expiré', variant: 'stone' };
}

function moderate(subscription, statut) {
    busyId.value = subscription.id;

    router.patch(route('super-admin.abonnements.update', subscription.id), { statut }, {
        preserveScroll: true,
        onSuccess: () => {
            pendingRefusal.value = null;
        },
        onError: () => {
                pushToast('error', "La mise à jour de l'abonnement a échoué. Réessayez dans un instant.");
            },
        onFinish: () => {
            busyId.value = null;
        },
    });
}

/**
 * Refuser une demande est irreversible : une confirmation explicite est
 * demandee avant l'envoi de la requete.
 */
function requestRefusal(subscription) {
    pendingRefusal.value = subscription;
}

function cancelRefusal() {
    pendingRefusal.value = null;
}

function confirmRefusal() {
    if (!pendingRefusal.value) {
        return;
    }

    moderate(pendingRefusal.value, 'refuse');
}
</script>

<template>
    <Head title="Gestion des abonnements" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace super administration"
                title="Abonnements professionnels"
                subtitle="Vérifiez les transactions avant d'activer une formule payante et suivez le revenu mensuel."
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.dashboard')">
                        <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                        Tableau de bord
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <section class="grid gap-5 sm:grid-cols-3" aria-label="Indicateurs d’abonnement">
                    <KcStat label="Demandes à vérifier" :value="props.summary.pending" tone="warning">
                        <template #icon>
                            <Sparkles class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="Abonnements actifs" :value="props.summary.active" tone="success">
                        <template #icon>
                            <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="Revenu mensuel estimé" :value="montantLabel(props.summary.monthly_revenue)" tone="brand">
                        <template #icon>
                            <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </section>

                <section aria-label="Formules actives" class="space-y-4">
                    <div>
                        <p class="kc-eyebrow">Offres</p>
                        <h2 class="mt-2 text-lg font-black leading-tight text-kc-text">Formules déclarées par les professionnels</h2>
                        <p class="mt-1 text-sm leading-6 text-kc-text-muted">La formule en cours est mise en avant.</p>
                    </div>

                    <div v-if="formules.length" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                        <KcCard
                            v-for="formule in formules"
                            :key="formule.nom"
                            :featured="formule.actifs > 0"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <h3 class="text-base font-black leading-tight text-kc-text">{{ formule.nom }}</h3>

                                <KcBadge :variant="formuleStatut(formule).variant" dot>
                                    {{ formuleStatut(formule).label }}
                                </KcBadge>
                            </div>

                            <p class="mt-3 text-sm leading-6 text-kc-text-muted">
                                {{ formule.total }} abonnement{{ formule.total > 1 ? 's' : '' }} au total
                            </p>

                            <p class="mt-1 text-xs text-kc-text-subtle">
                                {{ formule.actifs }} actif{{ formule.actifs > 1 ? 's' : '' }} ·
                                {{ formule.en_attente }} en attente
                            </p>
                        </KcCard>
                    </div>

                    <KcEmptyState
                        v-else
                        title="Aucune formule déclarée"
                        description="Les formules choisies par les professionnels apparaîtront ici."
                    >
                        <template #icon>
                            <Sparkles class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </section>

                <section aria-label="Demandes et historique des abonnements">
                    <div class="mb-4">
                        <p class="kc-eyebrow">Modération</p>
                        <h2 class="mt-2 text-lg font-black leading-tight text-kc-text">Demandes et historique</h2>
                        <p class="mt-1 text-sm leading-6 text-kc-text-muted">Vérifiez la transaction chez l’opérateur avant d’activer une formule payante.</p>
                    </div>

                    <KcAlert
                        v-if="pendingRefusal"
                        variant="error"
                        title="Confirmer le refus ?"
                        class="mb-6"
                    >
                        <p>
                            La demande d’abonnement {{ pendingRefusal.offre }} de {{ pendingRefusal.prestataire }} sera refusée. Cette action est irréversible.
                        </p>
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <KcButton
                                variant="danger"
                                size="sm"
                                :loading="busyId === pendingRefusal.id"
                                :disabled="busyId !== null"
                                @click="confirmRefusal"
                            >
                                Confirmer le refus ?
                            </KcButton>
                            <KcButton
                                variant="outline"
                                size="sm"
                                :disabled="busyId !== null"
                                @click="cancelRefusal"
                            >
                                Annuler
                            </KcButton>
                        </div>
                    </KcAlert>

                    <template v-if="props.abonnements && props.abonnements.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable caption="Demandes d’abonnement">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Professionnel</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Formule</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Paiement / référence</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Montant</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">État</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Demande</th>
                                        <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Action</th>
                                    </tr>
                                </template>

                                <tr
                                    v-for="item in props.abonnements"
                                    :key="item.id"
                                    class="align-top transition hover:bg-kc-surface-2"
                                >
                                    <td class="px-4 py-4">
                                        <p class="text-sm font-bold text-kc-text">{{ item.prestataire }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ item.email }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-sm font-bold text-kc-text-strong">{{ item.offre }}</td>
                                    <td class="px-4 py-4">
                                        <p class="text-sm capitalize text-kc-text-body">{{ item.moyen_paiement }}</p>
                                        <p class="mt-1 break-all text-xs text-kc-text-subtle">{{ item.reference }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-sm font-black text-kc-text">{{ montantLabel(item.montant) }}</td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="statutVariant(item.statut)" dot>
                                            {{ statutLabel(item.statut) }}
                                        </KcBadge>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-subtle">{{ item.date }}</td>
                                    <td class="px-4 py-4 text-right">
                                        <div v-if="item.modifiable" class="flex flex-wrap justify-end gap-2">
                                            <KcButton
                                                type="button"
                                                variant="dark"
                                                size="sm"
                                                :loading="busyId === item.id"
                                                :disabled="busyId !== null"
                                                @click="moderate(item, 'actif')"
                                            >
                                                <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                                                <span>Valider</span>
                                            </KcButton>
                                            <KcButton
                                                type="button"
                                                variant="danger"
                                                size="sm"
                                                :disabled="busyId !== null"
                                                @click="requestRefusal(item)"
                                            >
                                                <X class="h-4 w-4" aria-hidden="true" />
                                                <span>Refuser</span>
                                            </KcButton>
                                        </div>
                                        <span v-else class="text-xs font-bold uppercase tracking-label text-kc-text-subtle">—</span>
                                    </td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="space-y-4 md:hidden">
                            <article
                                v-for="item in props.abonnements"
                                :key="item.id"
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-base font-black text-kc-text">{{ item.prestataire }}</p>
                                        <p class="mt-1 break-all text-xs text-kc-text-subtle">{{ item.email }}</p>
                                    </div>

                                    <KcBadge :variant="statutVariant(item.statut)" dot>
                                        {{ statutLabel(item.statut) }}
                                    </KcBadge>
                                </div>

                                <dl class="mt-4 space-y-2 text-sm leading-6">
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Formule</dt>
                                        <dd class="text-right font-bold text-kc-text-strong">{{ item.offre }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Paiement</dt>
                                        <dd class="text-right capitalize text-kc-text-body">{{ item.moyen_paiement }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Référence</dt>
                                        <dd class="text-right break-all text-kc-text-subtle">{{ item.reference }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Montant</dt>
                                        <dd class="text-right font-black text-kc-text">{{ montantLabel(item.montant) }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Demande</dt>
                                        <dd class="text-right text-kc-text-subtle">{{ item.date }}</dd>
                                    </div>
                                </dl>

                                <div v-if="item.modifiable" class="mt-4 flex flex-wrap gap-2">
                                    <KcButton
                                        type="button"
                                        variant="dark"
                                        size="sm"
                                        :loading="busyId === item.id"
                                        :disabled="busyId !== null"
                                        @click="moderate(item, 'actif')"
                                    >
                                        <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                                        Valider
                                    </KcButton>
                                    <KcButton
                                        type="button"
                                        variant="danger"
                                        size="sm"
                                        :disabled="busyId !== null"
                                        @click="requestRefusal(item)"
                                    >
                                        <X class="h-4 w-4" aria-hidden="true" />
                                        Refuser
                                    </KcButton>
                                </div>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        title="Aucune demande d’abonnement"
                        description="Les demandes d'abonnement des professionnels apparaîtront ici."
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
