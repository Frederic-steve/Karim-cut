<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Banknote, Percent, ReceiptText, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';
import { formatCurrency } from '@/utils/currency';
import { pushToast } from '@/utils/toaster';
import KcAlert from '@/Components/KcAlert.vue';
import KcBreadcrumb from '@/Components/KcBreadcrumb.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCheckbox from '@/Components/KcCheckbox.vue';
import KcInput from '@/Components/KcInput.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcSelect from '@/Components/KcSelect.vue';

const props = defineProps({
    commande: Object,
    montant: String,
    commission: String,
    taux_commission: [Number, String],
    montant_net: String,
    canaux: Array,
});

const page = usePage();

const form = useForm({
    canal: props.canaux?.[0]?.value ?? '',
    reference_transaction: '',
    confirmation: false,
});

const canaux = computed(() => props.canaux ?? []);

/**
 * Le canal choisi : son numero de collecte est affiche en grand, c'est
 * le numero vers lequel le client doit effectuer le transfert.
 */
const canalChoisi = computed(() => canaux.value.find((canal) => canal.value === form.canal) ?? null);

const options = computed(() => canaux.value.map((canal) => ({
    value: canal.value,
    label: `${canal.label} — ${canal.numero}`,
})));

function fieldError(field) {
    return form.errors[field] ?? page.props.errors?.[field] ?? null;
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

function payer() {
    form.post(route('client.commandes.paiement.collecteur.store', props.commande.id), {
        preserveScroll: true,
        onError: () => {
            pushToast('error', 'La déclaration du paiement a échoué. Vérifiez les informations saisies.');
        },
    });
}
</script>

<template>
    <Head title="Régler ma commande" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace client"
                title="Régler ma commande"
                subtitle="Payez sur le numéro Mobile Money de la plateforme : la commission est prélevée et le solde est reversé au professionnel."
            >
                <template #actions>
                    <KcButton :href="route('client.commandes')" variant="outline">
                        <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                        Retour
                    </KcButton>
                </template>

                <KcBreadcrumb
                    class="mt-4"
                    :items="[
                        { label: 'Mon espace', href: route('client.dashboard') },
                        { label: 'Mes commandes', href: route('client.commandes') },
                        { label: 'Paiement' },
                    ]"
                />
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-5xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <KcAlert variant="info" title="Comment fonctionne ce paiement ?">
                    <p>
                        Effectuez le transfert sur le numéro de la plateforme ci-dessous, puis déclarez votre
                        règlement en indiquant la référence reçue par SMS. KARIM CUT prélève automatiquement
                        sa commission et reverse le solde au professionnel.
                    </p>
                </KcAlert>

                <KcAlert
                    v-if="canaux.length === 0"
                    variant="warning"
                    title="Paiement par le numéro de la plateforme indisponible"
                >
                    <p>
                        Aucun numéro de collecte n'est configuré pour le moment. Contactez l'administration
                        de KARIM CUT pour régler votre commande.
                    </p>
                </KcAlert>

                <template v-else>
                    <!-- Récapitulatif de la commande -->
                    <section class="rounded-lg border border-kc-border bg-kc-surface p-6 shadow-sm">
                        <h2 class="text-lg font-black text-kc-text">{{ commande.service }}</h2>
                        <p class="mt-1 text-sm text-kc-text-muted">{{ commande.prestataire }}</p>
                        <p class="mt-1 text-sm text-kc-text-subtle">{{ commande.date }}</p>

                        <dl class="mt-6 space-y-3 border-t border-kc-border pt-6 text-sm">
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-kc-text-muted">Montant de la prestation</dt>
                                <dd class="text-right font-black text-kc-text">{{ montantLabel(props.montant) }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-kc-text-muted">
                                    Commission plateforme ({{ props.taux_commission }} %)
                                </dt>
                                <dd class="text-right font-bold text-kc-warning">
                                    − {{ montantLabel(props.commission) }}
                                </dd>
                            </div>
                            <div class="flex items-start justify-between gap-4 border-t border-kc-border pt-3">
                                <dt class="font-bold text-kc-text">Reversé au professionnel</dt>
                                <dd class="text-right font-black text-kc-success">
                                    {{ montantLabel(props.montant_net) }}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <form class="space-y-6" @submit.prevent="payer">
                        <!-- Choix du canal -->
                        <section class="rounded-lg border border-kc-border bg-kc-surface p-6 shadow-sm">
                            <h2 class="text-base font-black text-kc-text">1. Choisissez votre moyen de paiement</h2>

                            <KcSelect
                                v-model="form.canal"
                                id="paiement-canal"
                                name="canal"
                                class="mt-4"
                                label="Numéro de la plateforme"
                                :options="options"
                                :error="fieldError('canal')"
                                required
                            />

                            <div
                                v-if="canalChoisi"
                                class="mt-4 flex items-center gap-3 rounded-lg border border-kc-accent-border bg-kc-accent-soft p-4"
                            >
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-kc-surface text-kc-accent">
                                    <Banknote class="h-5 w-5" aria-hidden="true" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold uppercase tracking-[0.12em] text-kc-accent">
                                        Transférez {{ montantLabel(props.montant) }} au
                                    </p>
                                    <p class="mt-1 text-xl font-black tracking-tight text-kc-accent-strong">
                                        {{ canalChoisi.numero }}
                                    </p>
                                </div>
                            </div>
                        </section>

                        <!-- Déclaration du règlement -->
                        <section class="rounded-lg border border-kc-border bg-kc-surface p-6 shadow-sm">
                            <h2 class="text-base font-black text-kc-text">2. Déclarez votre transfert</h2>

                            <KcInput
                                v-model="form.reference_transaction"
                                id="paiement-reference"
                                name="reference_transaction"
                                class="mt-4"
                                label="Référence de la transaction"
                                placeholder="Ex. MP260723.1234.A12345"
                                hint="Reprise de la référence reçue par SMS après votre transfert."
                                :error="fieldError('reference_transaction')"
                                required
                            />

                            <div class="mt-5">
                                <KcCheckbox
                                    v-model="form.confirmation"
                                    id="paiement-confirmation"
                                    name="confirmation"
                                >
                                    J'ai effectué le transfert de {{ montantLabel(props.montant) }} sur le numéro
                                    de la plateforme et je confirme cette déclaration.
                                </KcCheckbox>
                                <p v-if="fieldError('confirmation')" class="mt-1 text-sm text-kc-accent">
                                    {{ fieldError('confirmation') }}
                                </p>
                            </div>
                        </section>

                        <div class="flex flex-wrap items-center justify-end gap-3">
                            <KcButton :href="route('client.commandes')" variant="outline" size="lg">
                                Annuler
                            </KcButton>
                            <KcButton type="submit" variant="primary" size="lg" :loading="form.processing">
                                <ReceiptText class="h-4 w-4" aria-hidden="true" />
                                Confirmer mon paiement
                            </KcButton>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
