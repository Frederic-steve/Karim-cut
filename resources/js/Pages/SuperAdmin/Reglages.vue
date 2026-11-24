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
import { t } from '@/utils/i18n';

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
    <Head :title="t('pages.superadmin.reglages.page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.superadmin.eyebrow')"
                :title="t('pages.superadmin.reglages.title')"
                :subtitle="t('pages.superadmin.reglages.subtitle')"
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.dashboard')">
                        <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.superadmin.reglages.action_dashboard') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" :aria-label="t('pages.superadmin.reglages.aria_stats')">
                    <KcStat :label="t('pages.superadmin.reglages.stat_amount')" :value="props.resume.montant_encaisse" tone="success">
                        <template #icon>
                            <Banknote class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat :label="t('pages.superadmin.reglages.stat_commissions')" :value="props.resume.commissions" tone="brand">
                        <template #icon>
                            <Percent class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat
                        :label="t('pages.superadmin.reglages.stat_commissions_month')"
                        :value="props.resume.commissions_mois"
                        tone="brand"
                    />

                    <KcStat :label="t('pages.superadmin.reglages.stat_transactions')" :value="props.resume.transactions" tone="neutral" />
                </section>

                <div class="grid gap-8 lg:grid-cols-2">
                    <KcCard :title="t('pages.superadmin.reglages.commission_title')" :subtitle="t('pages.superadmin.reglages.commission_subtitle')">
                        <form @submit.prevent="updateCommission">
                            <KcInput
                                v-model="commissionModel"
                                id="commission"
                                type="number"
                                name="commission"
                                :label="t('pages.superadmin.reglages.commission_label')"
                                :hint="t('pages.superadmin.reglages.commission_hint')"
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
                                {{ commissionForm.processing
                                    ? t('pages.superadmin.reglages.saving')
                                    : t('pages.superadmin.reglages.action_save_rate') }}
                            </KcButton>
                        </form>
                    </KcCard>

                    <KcCard :title="t('pages.superadmin.reglages.contact_title')" :subtitle="t('pages.superadmin.reglages.contact_subtitle')">
                        <form @submit.prevent="updatePlateforme" class="space-y-5">
                            <KcInput
                                v-model="plateformeForm.numero_orange_money"
                                id="numero_orange_money"
                                name="numero_orange_money"
                                :label="t('pages.superadmin.reglages.orange_money_label')"
                                :placeholder="t('pages.superadmin.reglages.placeholder_phone')"
                                :hint="t('pages.superadmin.reglages.orange_money_hint')"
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
                                :label="t('pages.superadmin.reglages.mtn_momo_label')"
                                :placeholder="t('pages.superadmin.reglages.placeholder_phone')"
                                :hint="t('pages.superadmin.reglages.mtn_momo_hint')"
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
                                :label="t('pages.superadmin.reglages.email_label')"
                                :placeholder="t('pages.superadmin.reglages.placeholder_email')"
                                :hint="t('pages.superadmin.reglages.email_hint')"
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
                                {{ plateformeForm.processing
                                    ? t('pages.superadmin.reglages.saving')
                                    : t('pages.superadmin.reglages.action_save_contact') }}
                            </KcButton>
                        </form>
                    </KcCard>
                </div>

                <KcAlert variant="info" :title="t('pages.superadmin.reglages.alert_title')">
                    <p class="flex items-start gap-2">
                        <Info class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>
                            {{ t('pages.superadmin.reglages.alert_text') }}
                        </span>
                    </p>
                </KcAlert>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
