<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { CheckCircle2, Circle, Eye } from 'lucide-vue-next';
import { computed } from 'vue';
import { t } from '@/utils/i18n';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcFicheSalon from '@/Components/KcFicheSalon.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcProgress from '@/Components/KcProgress.vue';

const props = defineProps({
    prestataire: Object,
    statut_validation: String,
});

/**
 * Bilan de la fiche : chaque element est lu sur les donnees reelles du
 * salon, rien n'est estime.
 */
const elements = computed(() => {
    const p = props.prestataire ?? {};
    const photos = new Set([p.photo_vitrine, ...(p.photos ?? [])].filter(Boolean));

    return [
        { cle: 'photo', fait: Boolean(p.photo_vitrine) },
        { cle: 'bio', fait: Boolean(p.bio && String(p.bio).trim()) },
        { cle: 'address', fait: Boolean(p.adresse_salon || p.quartier) },
        { cle: 'phone', fait: Boolean(p.telephone_salon) },
        { cle: 'services', fait: (p.services ?? []).length > 0 },
        { cle: 'gallery', fait: photos.size >= 3 },
    ];
});

const faits = computed(() => elements.value.filter((element) => element.fait).length);
const complet = computed(() => faits.value === elements.value.length);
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

        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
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

            <!-- Bilan de la fiche : ce qui est renseigne, ce qui manque. -->
            <section class="rounded-xl border border-kc-border bg-kc-surface p-5" aria-labelledby="bilan-fiche">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="bilan-fiche" class="text-base font-semibold text-kc-text">{{ t('pages.prestataire.apercu.checklist_title') }}</h2>
                    <p class="tabular text-sm text-kc-text-muted">
                        {{ complet
                            ? t('pages.prestataire.apercu.checklist_complete')
                            : t('pages.prestataire.apercu.checklist_count', { done: faits, total: elements.length }) }}
                    </p>
                </div>
                <KcProgress class="mt-3" :value="faits" :max="elements.length" />

                <ul class="mt-4 grid gap-x-6 gap-y-2 sm:grid-cols-2">
                    <li v-for="element in elements" :key="element.cle" class="flex items-center gap-2 text-sm">
                        <CheckCircle2 v-if="element.fait" class="h-4 w-4 shrink-0 text-kc-success" aria-hidden="true" />
                        <Circle v-else class="h-4 w-4 shrink-0 text-kc-text-faint" aria-hidden="true" />
                        <span :class="element.fait ? 'text-kc-text-body' : 'font-medium text-kc-text'">{{ t(`pages.prestataire.apercu.checklist_items.${element.cle}`) }}</span>
                        <span class="sr-only">: {{ element.fait ? t('pages.prestataire.apercu.checklist_done') : t('pages.prestataire.apercu.checklist_missing') }}</span>
                    </li>
                </ul>

                <div v-if="!complet" class="mt-4 flex flex-wrap gap-2 border-t border-kc-border pt-4">
                    <KcButton :href="route('prestataire.profil.edit')" variant="outline" size="sm">
                        {{ t('pages.prestataire.apercu.checklist_edit') }}
                    </KcButton>
                    <KcButton :href="route('prestataire.services')" variant="ghost" size="sm">
                        {{ t('pages.prestataire.apercu.checklist_services') }}
                    </KcButton>
                </div>
            </section>
        </div>

        <!-- La fiche telle que la voient les clients, dans un cadre distinct. -->
        <section v-if="props.prestataire" class="mt-10" aria-labelledby="vue-client">
            <p id="vue-client" class="flex items-center gap-2 text-sm font-medium text-kc-text-muted">
                <Eye class="h-4 w-4" aria-hidden="true" />
                {{ t('pages.prestataire.apercu.preview_label') }}
            </p>
            <div class="mt-3 rounded-2xl border border-dashed border-kc-border-strong p-4 sm:p-6 lg:p-8">
                <KcFicheSalon
                    :prestataire="props.prestataire"
                    :verified="props.statut_validation === 'valide'"
                    heading-tag="h2"
                >
                    <template #booking>
                        <p class="text-sm leading-6 text-kc-text-muted">{{ t('pages.prestataire.apercu.booking_preview') }}</p>
                    </template>
                    <template #services-empty>
                        <KcButton :href="route('prestataire.services')" variant="primary">
                            {{ t('pages.prestataire.apercu.add_service') }}
                        </KcButton>
                    </template>
                </KcFicheSalon>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
