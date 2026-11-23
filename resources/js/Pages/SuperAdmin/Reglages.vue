<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Banknote, Info, LayoutDashboard, Percent, Smartphone } from 'lucide-vue-next';
import { computed } from 'vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcInput from '@/Components/KcInput.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcStat from '@/Components/KcStat.vue';

const props = defineProps({
    reglages: Object,
    resume: Object,
});

const commissionForm = useForm({ commission: props.reglages?.commission ?? 5 });

const plateformeForm = useForm({
    numero_orange_money: props.reglages?.numero_orange_money ?? '',
    numero_mtn_momo: props.reglages?.numero_mtn_momo ?? '',
    email_administration: props.reglages?.email_administration ?? '',
});

/**
 * Le champ de saisie renvoie une chaine : on la convertit en nombre
 * pour conserver exactement le meme type que la valeur initiale du formulaire.
 */
const commissionModel = computed({
    get: () => (commissionForm.commission === null || commissionForm.commission === undefined ? '' : commissionForm.commission),
    set: (value) => {
        if (value === '' || value === null || value === undefined) {
            commissionForm.commission = '';

            return;
        }

        const parsed = Number(value);

        commissionForm.commission = Number.isFinite(parsed) ? parsed : value;
    },
});

function updateCommission() {
    commissionForm.patch(route('super-admin.commission.update'), {
        preserveScroll: true,
    });
}

function updatePlateforme() {
    plateformeForm.patch(route('super-admin.reglages.update'), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Réglages de la plateforme" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace super administration"
                title="Réglages de la plateforme"
                subtitle="Commission appliquée aux paiements et coordonnées de collecte de la plateforme."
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

                <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Résumé des commissions">
                    <KcStat label="Montant encaissé" :value="props.resume.montant_encaisse" tone="success">
                        <template #icon>
                            <Banknote class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="Commissions perçues" :value="props.resume.commissions" tone="brand">
                        <template #icon>
                            <Percent class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat
                        label="Commissions du mois"
                        :value="props.resume.commissions_mois"
                        tone="brand"
                    />

                    <KcStat label="Transactions encaissées" :value="props.resume.transactions" tone="neutral" />
                </section>

                <div class="grid gap-8 lg:grid-cols-2">
                    <KcCard title="Commission plateforme" subtitle="Taux prélevé sur chaque paiement enregistré.">
                        <form @submit.prevent="updateCommission">
                            <KcInput
                                v-model="commissionModel"
                                id="commission"
                                type="number"
                                name="commission"
                                label="Taux de commission (%)"
                                hint="Valeur comprise entre 0 et 100. Appliqué aux prochains paiements."
                                required
                                :error="commissionForm.errors.commission"
                            />

                            <KcButton
                                type="submit"
                                variant="primary"
                                size="lg"
                                class="mt-5 w-full"
                                :loading="commissionForm.processing"
                                :disabled="commissionForm.processing"
                            >
                                {{ commissionForm.processing ? 'Enregistrement…' : 'Enregistrer le taux' }}
                            </KcButton>
                        </form>
                    </KcCard>

                    <KcCard title="Coordonnées de la plateforme" subtitle="Numéros utilisés pour la collecte des paiements.">
                        <form @submit.prevent="updatePlateforme" class="space-y-5">
                            <KcInput
                                v-model="plateformeForm.numero_orange_money"
                                id="numero_orange_money"
                                name="numero_orange_money"
                                label="Numéro Orange Money de la plateforme"
                                placeholder="6 50 12 34 56"
                                hint="Numéro de collecte de la plateforme (Orange Money)."
                                :error="plateformeForm.errors.numero_orange_money"
                            >
                                <template #icon>
                                    <Smartphone class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                                </template>
                            </KcInput>

                            <KcInput
                                v-model="plateformeForm.numero_mtn_momo"
                                id="numero_mtn_momo"
                                name="numero_mtn_momo"
                                label="Numéro MTN MoMo de la plateforme"
                                placeholder="6 50 12 34 56"
                                hint="Numéro de collecte de la plateforme (MTN Mobile Money)."
                                :error="plateformeForm.errors.numero_mtn_momo"
                            >
                                <template #icon>
                                    <Smartphone class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                                </template>
                            </KcInput>

                            <KcInput
                                v-model="plateformeForm.email_administration"
                                id="email_administration"
                                name="email_administration"
                                type="email"
                                label="E-mail de contact de l'administration"
                                placeholder="contact@karim-cut.cm"
                                hint="Adresse utilisée pour les notifications d'administration."
                                :error="plateformeForm.errors.email_administration"
                            />

                            <KcButton
                                type="submit"
                                variant="primary"
                                size="lg"
                                class="w-full"
                                :loading="plateformeForm.processing"
                                :disabled="plateformeForm.processing"
                            >
                                {{ plateformeForm.processing ? 'Enregistrement…' : 'Enregistrer les coordonnées' }}
                            </KcButton>
                        </form>
                    </KcCard>
                </div>

                <KcAlert variant="info" title="Comment fonctionne la collecte des commissions ?">
                    <p class="flex items-start gap-2">
                        <Info class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>
                            Les commissions prélevées sur les paiements sont enregistrées automatiquement sur la plateforme.
                            Les numéros ci-dessus sont les comptes de collecte de la plateforme : le retrait des commissions
                            se fait manuellement, depuis le compte Mobile Money de l'administration, vers le compte de la plateforme.
                        </span>
                    </p>
                </KcAlert>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
