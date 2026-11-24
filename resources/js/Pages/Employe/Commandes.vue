<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { CalendarDays, CheckCircle2, UserX } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcTable from '@/Components/KcTable.vue';
import { t } from '@/utils/i18n';
import { statutVariant } from '@/utils/statut';

const props = defineProps({
    employe: Object,
    commandes: Object,
});

const actionEnCours = ref(null);

const reservations = computed(() => props.commandes?.data ?? []);

/**
 * Met a jour le statut d'une reservation confiee.
 */
function changerStatut(commande, statut) {
    if (actionEnCours.value !== null) {
        return;
    }

    actionEnCours.value = `${commande.id}-${statut}`;

    router.patch(
        route('employe.commandes.update', commande.id),
        { statut },
        {
            preserveScroll: true,
            onFinish: () => {
                actionEnCours.value = null;
            },
        }
    );
}

function libelleAction(statut) {
    if (statut === 'confirmee') {
        return t('pages.employe.actions.confirm');
    }

    if (statut === 'terminee') {
        return t('pages.employe.actions.complete');
    }

    if (statut === 'no_show') {
        return t('pages.employe.actions.no_show');
    }

    return t('pages.employe.actions.update');
}
</script>

<template>
    <Head :title="t('pages.employe.orders.title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.employe.orders.eyebrow')"
                :title="t('pages.employe.orders.title')"
                :subtitle="t('pages.employe.orders.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('employe.dashboard')" variant="outline">
                        {{ t('pages.employe.orders.back_to_schedule') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <template v-if="reservations.length">
                    <div class="hidden md:block">
                        <KcTable :caption="t('pages.employe.orders.table_caption')">
                            <template #head>
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.employe.orders.column_client') }}</th>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.employe.orders.column_service') }}</th>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.employe.orders.column_date') }}</th>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.employe.orders.column_status') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.employe.orders.column_actions') }}</th>
                                </tr>
                            </template>

                            <tr v-for="commande in reservations" :key="commande.id" class="align-top">
                                <td class="px-4 py-4">
                                    <p class="text-sm font-black text-kc-text">{{ commande.client }}</p>
                                    <p v-if="commande.client_telephone" class="text-xs text-kc-text-subtle">
                                        {{ commande.client_telephone }}
                                    </p>
                                </td>
                                <td class="px-4 py-4 text-sm text-kc-text-body">{{ commande.service }}</td>
                                <td class="px-4 py-4 text-sm text-kc-text-body">{{ commande.date_heure }}</td>
                                <td class="px-4 py-4">
                                    <KcBadge :variant="statutVariant(commande.statut)" dot>
                                        {{ commande.statut_libelle }}
                                    </KcBadge>
                                </td>
                                <td class="px-4 py-4">
                                    <div v-if="commande.actions.length" class="flex flex-wrap items-center justify-end gap-2">
                                        <KcButton
                                            v-for="action in commande.actions"
                                            :key="action"
                                            :variant="action === 'terminee' ? 'primary' : 'outline'"
                                            size="sm"
                                            :loading="actionEnCours === `${commande.id}-${action}`"
                                            :disabled="actionEnCours !== null"
                                            @click="changerStatut(commande, action)"
                                        >
                                            <CheckCircle2 v-if="action === 'confirmee'" class="h-4 w-4" aria-hidden="true" />
                                            <UserX v-else-if="action === 'no_show'" class="h-4 w-4" aria-hidden="true" />
                                            {{ libelleAction(action) }}
                                        </KcButton>
                                    </div>
                                    <span v-else class="text-xs text-kc-text-faint">—</span>
                                </td>
                            </tr>
                        </KcTable>
                    </div>

                    <div class="space-y-4 md:hidden">
                        <KcCard v-for="commande in reservations" :key="commande.id">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-black text-kc-text">{{ commande.client }}</p>
                                    <p class="text-xs text-kc-text-subtle">{{ commande.service }}</p>
                                </div>

                                <KcBadge :variant="statutVariant(commande.statut)" dot>
                                    {{ commande.statut_libelle }}
                                </KcBadge>
                            </div>

                            <p class="mt-3 text-sm text-kc-text-muted">{{ commande.date_heure }}</p>

                            <div v-if="commande.actions.length" class="mt-4 flex flex-wrap gap-2 border-t border-kc-border pt-4">
                                <KcButton
                                    v-for="action in commande.actions"
                                    :key="action"
                                    :variant="action === 'terminee' ? 'primary' : 'outline'"
                                    size="sm"
                                    :loading="actionEnCours === `${commande.id}-${action}`"
                                    :disabled="actionEnCours !== null"
                                    @click="changerStatut(commande, action)"
                                >
                                    {{ libelleAction(action) }}
                                </KcButton>
                            </div>
                        </KcCard>
                    </div>
                </template>

                <KcEmptyState
                    v-else
                    :title="t('pages.employe.orders.empty_title')"
                    :description="t('pages.employe.orders.empty_description')"
                >
                    <template #icon>
                        <CalendarDays class="h-4 w-4" aria-hidden="true" />
                    </template>
                </KcEmptyState>

                <KcPagination
                    v-if="reservations.length"
                    class="mt-8"
                    :paginator="props.commandes"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
