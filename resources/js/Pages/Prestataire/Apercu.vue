<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { t } from '@/utils/i18n';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcFicheSalon from '@/Components/KcFicheSalon.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';

const props = defineProps({
    prestataire: Object,
    statut_validation: String,
});
</script>

<template>
    <Head :title="t('pages.prestataire.apercu.head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :title="t('pages.prestataire.apercu.title')"
                :subtitle="t('pages.prestataire.apercu.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('prestataire.profil.edit')" variant="outline">
                        {{ t('pages.prestataire.apercu.edit_profile') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <KcAlert
            v-if="props.statut_validation !== 'valide'"
            variant="warning"
            :title="t('pages.prestataire.apercu.private_title')"
        >
            {{ t('pages.prestataire.apercu.private_message') }}
        </KcAlert>

        <KcAlert v-else variant="success" :title="t('pages.prestataire.apercu.visible_title')">
            {{ t('pages.prestataire.apercu.visible_message') }}
        </KcAlert>

        <KcFicheSalon
            v-if="props.prestataire"
            class="mt-8"
            :prestataire="props.prestataire"
            :verified="props.statut_validation === 'valide'"
            heading-tag="h2"
        >
            <template #booking>
                <p class="text-sm leading-6 text-kc-text-muted">{{ t('pages.prestataire.apercu.client_preview') }}</p>
            </template>
            <template #services-empty>
                <KcButton :href="route('prestataire.services')" variant="primary">
                    {{ t('pages.prestataire.apercu.add_service') }}
                </KcButton>
            </template>
        </KcFicheSalon>
    </AuthenticatedLayout>
</template>
