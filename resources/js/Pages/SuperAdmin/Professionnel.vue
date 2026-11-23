<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BadgeCheck,
    CalendarDays,
    Check,
    Mail,
    MapPin,
    Phone,
    Scissors,
    Star,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcAvatar from '@/Components/KcAvatar.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcStat from '@/Components/KcStat.vue';
import KcTable from '@/Components/KcTable.vue';
import { pushToast } from '@/utils/toaster';
import { t, tc } from '@/utils/i18n';
import { statutLabel, statutVariant, typeProfessionnelLabel } from '@/utils/statut';

const props = defineProps({
    professionnel: Object,
    services: Array,
    avis: Array,
    activite: Object,
    commandes: Array,
    employes: Array,
    points_a_completer: Array,
});

const busy = ref(false);
const pendingRefusal = ref(false);

const enAttente = props.professionnel?.statut === 'en_attente';

/**
 * Libelles produits par le serveur (lieu de prestation, points manquants).
 *
 * Les controleurs historiques renvoient un libelle en francais : il est
 * traduit via le dictionnaire, la cle restant le libelle d'origine.
 */
function libelle(valeur) {
    const cle = `pages.superadmin.libelles.${valeur}`;

    const traduit = t(cle);

    return traduit === cle ? valeur : traduit;
}

/** Libelle traduit du statut de validation de la fiche professionnelle. */
const statutFiche = computed(() => statutLabel(props.professionnel?.statut, 'validation'));

/** Sous-titre de la page : metier, ville et date d'inscription. */
const sousTitre = computed(() => t('pages.superadmin.professionnel.subtitle', {
    metier: typeProfessionnelLabel(props.professionnel?.metier_brut),
    ville: props.professionnel?.ville ?? t('pages.superadmin.professionnel.city_unknown'),
    registered: t('pages.superadmin.professionnel.registered_on', {
        date: props.professionnel?.inscrit ?? '—',
    }),
}));

/** Nombre d'avis et note moyenne de la fiche. */
const resumeAvis = computed(() => t('pages.superadmin.professionnel.reviews_summary', {
    count: props.activite?.nombre_avis ?? 0,
    note: props.activite?.note_moyenne ?? '—',
}));

function reviewer(statut_validation) {
    busy.value = true;

    router.patch(
        route('super-admin.professionnels.validation', props.professionnel.id),
        { statut_validation },
        {
            preserveScroll: true,
            onSuccess: () => {
                pendingRefusal.value = false;
            },
            onError: () => {
                pushToast('error', t('pages.superadmin.professionnel.error_update'));
            },
            onFinish: () => {
                busy.value = false;
            },
        },
    );
}

function valider() {
    reviewer('valide');
}

function requestRefusal() {
    pendingRefusal.value = true;
}

function cancelRefusal() {
    pendingRefusal.value = false;
}

function confirmRefusal() {
    reviewer('refuse');
}
</script>

<template>
    <Head :title="t('pages.superadmin.professionnel.page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.superadmin.eyebrow')"
                :title="props.professionnel?.nom ?? t('pages.superadmin.professionnel.title_fallback')"
                :subtitle="sousTitre"
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.professionnels.index')">
                        <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.superadmin.professionnel.action_all') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <!-- Bandeau de validation -->
                <KcAlert
                    v-if="enAttente"
                    variant="warning"
                    :title="t('pages.superadmin.professionnel.pending_alert_title')"
                >
                    <p>
                        {{ t('pages.superadmin.professionnel.pending_alert_text') }}
                    </p>

                    <div class="mt-4 flex flex-wrap items-center gap-3">
                        <KcButton
                            type="button"
                            variant="primary"
                            :loading="busy"
                            :disabled="busy"
                            @click="valider"
                        >
                            <Check class="h-4 w-4" aria-hidden="true" />
                            {{ t('pages.superadmin.professionnel.action_validate') }}
                        </KcButton>

                        <KcButton
                            type="button"
                            variant="danger"
                            :disabled="busy"
                            @click="requestRefusal"
                        >
                            <X class="h-4 w-4" aria-hidden="true" />
                            {{ t('pages.superadmin.professionnel.action_refuse') }}
                        </KcButton>
                    </div>
                </KcAlert>

                <KcAlert
                    v-else
                    :variant="props.professionnel?.statut === 'valide' ? 'success' : 'error'"
                    :title="t('pages.superadmin.professionnel.profile_status', { status: statutFiche })"
                >
                    <p>
                        <template v-if="props.professionnel?.statut === 'valide'">
                            {{ t('pages.superadmin.professionnel.validated_alert_text') }}
                        </template>
                        <template v-else>
                            {{ t('pages.superadmin.professionnel.refused_alert_text') }}
                        </template>
                    </p>
                </KcAlert>

                <KcAlert
                    v-if="pendingRefusal"
                    variant="error"
                    :title="t('pages.superadmin.professionnel.refusal_confirm_title')"
                >
                    <p>
                        {{ t('pages.superadmin.professionnel.refusal_confirm_text', {
                            name: props.professionnel?.nom,
                        }) }}
                    </p>

                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <KcButton
                            variant="danger"
                            size="sm"
                            :loading="busy"
                            :disabled="busy"
                            @click="confirmRefusal"
                        >
                            {{ t('pages.superadmin.professionnel.action_confirm_refusal') }}
                        </KcButton>
                        <KcButton
                            variant="outline"
                            size="sm"
                            :disabled="busy"
                            @click="cancelRefusal"
                        >
                            {{ t('common.cancel') }}
                        </KcButton>
                    </div>
                </KcAlert>

                <div class="grid gap-10 lg:grid-cols-[minmax(0,1.65fr)_minmax(18rem,0.85fr)]">
                    <!-- Colonne principale : le dossier complet -->
                    <div class="min-w-0 space-y-8">

                        <KcCard
                            :title="t('pages.superadmin.professionnel.identity_title')"
                            :subtitle="t('pages.superadmin.professionnel.identity_subtitle')"
                        >
                            <div class="flex flex-wrap items-center gap-5">
                                <KcAvatar :name="props.professionnel?.nom" :src="props.professionnel?.photo_vitrine" size="xl" />

                                <dl class="grid flex-1 gap-x-8 gap-y-4 sm:grid-cols-2">
                                    <div>
                                        <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_salon_name') }}</dt>
                                        <dd class="mt-1 text-sm font-bold text-kc-text">{{ props.professionnel?.nom_salon ?? '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_job') }}</dt>
                                        <dd class="mt-1 text-sm font-bold text-kc-text">
                                            {{ typeProfessionnelLabel(props.professionnel?.metier_brut) }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_email') }}</dt>
                                        <dd class="mt-1 flex items-center gap-2 text-sm text-kc-text-body">
                                            <Mail class="h-4 w-4 shrink-0 text-kc-text-faint" aria-hidden="true" />
                                            <span class="break-all">{{ props.professionnel?.email }}</span>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_phone') }}</dt>
                                        <dd class="mt-1 flex items-center gap-2 text-sm text-kc-text-body">
                                            <Phone class="h-4 w-4 shrink-0 text-kc-text-faint" aria-hidden="true" />
                                            {{ props.professionnel?.telephone ?? '—' }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_email_verified') }}</dt>
                                        <dd class="mt-1">
                                            <KcBadge :variant="props.professionnel?.email_verifie ? 'emerald' : 'amber'" dot>
                                                {{ props.professionnel?.email_verifie
                                                    ? t('pages.superadmin.professionnel.email_verified')
                                                    : t('pages.superadmin.professionnel.email_not_verified') }}
                                            </KcBadge>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_account') }}</dt>
                                        <dd class="mt-1">
                                            <KcBadge :variant="props.professionnel?.actif ? 'emerald' : 'rose'" dot>
                                                {{ props.professionnel?.actif
                                                    ? t('pages.superadmin.professionnel.account_active')
                                                    : t('pages.superadmin.professionnel.account_suspended') }}
                                            </KcBadge>
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        </KcCard>

                        <KcCard
                            :title="t('pages.superadmin.professionnel.location_title')"
                            :subtitle="t('pages.superadmin.professionnel.location_subtitle')"
                        >
                            <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2">
                                <div>
                                    <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_city') }}</dt>
                                    <dd class="mt-1 text-sm text-kc-text">{{ props.professionnel?.ville ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_district') }}</dt>
                                    <dd class="mt-1 text-sm text-kc-text">{{ props.professionnel?.quartier ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_salon_address') }}</dt>
                                    <dd class="mt-1 text-sm text-kc-text">{{ props.professionnel?.adresse_salon ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_salon_phone') }}</dt>
                                    <dd class="mt-1 text-sm text-kc-text">{{ props.professionnel?.telephone_salon ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_home_visits') }}</dt>
                                    <dd class="mt-1">
                                        <KcBadge :variant="props.professionnel?.accepte_domicile ? 'emerald' : 'stone'" dot>
                                            {{ props.professionnel?.accepte_domicile
                                                ? t('pages.superadmin.professionnel.home_accepted')
                                                : t('pages.superadmin.professionnel.home_salon_only') }}
                                        </KcBadge>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_account_address') }}</dt>
                                    <dd class="mt-1 flex items-start gap-2 text-sm text-kc-text">
                                        <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-kc-text-faint" aria-hidden="true" />
                                        {{ props.professionnel?.adresse ?? '—' }}
                                    </dd>
                                </div>
                            </dl>
                        </KcCard>

                        <KcCard
                            :title="t('pages.superadmin.professionnel.presentation_title')"
                            :subtitle="t('pages.superadmin.professionnel.presentation_subtitle')"
                        >
                            <p class="whitespace-pre-line text-sm leading-7 text-kc-text-body">
                                {{ props.professionnel?.bio ?? t('pages.superadmin.professionnel.presentation_empty') }}
                            </p>
                        </KcCard>

                        <KcCard
                            v-if="props.professionnel?.photos?.length"
                            :title="t('pages.superadmin.professionnel.gallery_title')"
                            :subtitle="t('pages.superadmin.professionnel.gallery_subtitle')"
                        >
                            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                                <img
                                    v-for="(photo, index) in props.professionnel.photos"
                                    :key="index"
                                    :src="photo"
                                    :alt="t('pages.superadmin.professionnel.gallery_photo_alt', { index: index + 1 })"
                                    class="aspect-[4/3] w-full rounded-lg border border-kc-border object-cover"
                                    loading="lazy"
                                />
                            </div>
                        </KcCard>

                        <KcCard
                            :title="t('pages.superadmin.professionnel.services_title')"
                            :subtitle="t('pages.superadmin.professionnel.services_subtitle')"
                        >
                            <template v-if="props.services?.length">
                                <ul class="space-y-4">
                                    <li
                                        v-for="service in props.services"
                                        :key="service.id"
                                        class="flex flex-wrap items-start gap-4 rounded-lg border border-kc-border p-4"
                                    >
                                        <img
                                            v-if="service.image"
                                            :src="service.image"
                                            :alt="service.nom"
                                            class="h-16 w-16 shrink-0 rounded-lg border border-kc-border object-cover"
                                            loading="lazy"
                                        />
                                        <div
                                            v-else
                                            class="flex h-16 w-16 items-center justify-center rounded-lg bg-kc-surface-3 text-kc-text-faint"
                                        >
                                            <Scissors class="h-6 w-6" aria-hidden="true" />
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-bold text-kc-text">{{ service.nom }}</p>
                                            <p class="mt-1 text-sm leading-6 text-kc-text-muted">
                                                {{ service.description ?? t('pages.superadmin.professionnel.service_description_empty') }}
                                            </p>
                                            <p class="mt-1 text-xs text-kc-text-subtle">
                                                {{ libelle(service.type) }} · {{ service.duree }} min
                                            </p>
                                        </div>

                                        <p class="text-sm font-black text-kc-text">{{ service.prix }}</p>
                                    </li>
                                </ul>
                            </template>

                            <KcEmptyState
                                v-else
                                :title="t('pages.superadmin.professionnel.services_empty_title')"
                                :description="t('pages.superadmin.professionnel.services_empty_description')"
                            >
                                <template #icon>
                                    <Scissors class="h-4 w-4" aria-hidden="true" />
                                </template>
                            </KcEmptyState>
                        </KcCard>

                        <KcCard :title="t('pages.superadmin.professionnel.reviews_title')" :subtitle="resumeAvis">
                            <template v-if="props.avis?.length">
                                <ul class="space-y-4">
                                    <li v-for="avis in props.avis" :key="avis.id" class="rounded-lg border border-kc-border p-4">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <p class="text-sm font-bold text-kc-text">{{ avis.auteur }}</p>
                                            <p class="text-xs text-kc-text-subtle">{{ avis.date }}</p>
                                        </div>

                                        <p class="mt-1 flex items-center gap-1 text-kc-warning">
                                            <Star
                                                v-for="etoile in 5"
                                                :key="etoile"
                                                class="h-3.5 w-3.5"
                                                :class="etoile <= avis.note ? 'fill-current' : 'text-kc-text-faint'"
                                                aria-hidden="true"
                                            />
                                            <span class="sr-only">
                                                {{ t('pages.superadmin.professionnel.rating_out_of_five', { note: avis.note }) }}
                                            </span>
                                        </p>

                                        <p class="mt-2 text-sm leading-6 text-kc-text-body">{{ avis.commentaire ?? '—' }}</p>
                                    </li>
                                </ul>
                            </template>

                            <KcEmptyState
                                v-else
                                :title="t('pages.superadmin.professionnel.reviews_empty_title')"
                                :description="t('pages.superadmin.professionnel.reviews_empty_description')"
                            >
                                <template #icon>
                                    <Star class="h-4 w-4" aria-hidden="true" />
                                </template>
                            </KcEmptyState>
                        </KcCard>

                        <KcCard
                            :title="t('pages.superadmin.professionnel.bookings_title')"
                            :subtitle="t('pages.superadmin.professionnel.bookings_subtitle')"
                        >
                            <template v-if="props.commandes?.length">
                                <KcTable :caption="t('pages.superadmin.professionnel.bookings_caption')" dense>
                                    <template #head>
                                        <tr>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.professionnel.col_client') }}</th>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.professionnel.col_service') }}</th>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('common.date') }}</th>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('common.amount') }}</th>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('common.status') }}</th>
                                        </tr>
                                    </template>

                                    <tr
                                        v-for="commande in props.commandes"
                                        :key="commande.id"
                                        class="align-top transition hover:bg-kc-surface-2"
                                    >
                                        <td class="px-3 py-4 text-sm font-bold text-kc-text">{{ commande.client }}</td>
                                        <td class="px-3 py-4 text-sm text-kc-text-body">
                                            {{ commande.service }}
                                            <span class="mt-1 block text-xs text-kc-text-subtle">{{ libelle(commande.lieu) }}</span>
                                        </td>
                                        <td class="px-3 py-4 text-sm text-kc-text-muted">{{ commande.date }}</td>
                                        <td class="px-3 py-4 text-sm font-bold text-kc-text">{{ commande.montant }}</td>
                                        <td class="px-3 py-4">
                                            <KcBadge :variant="statutVariant(commande.statut, 'commande')" dot>
                                                {{ statutLabel(commande.statut, 'commande') }}
                                            </KcBadge>
                                        </td>
                                    </tr>
                                </KcTable>
                            </template>

                            <KcEmptyState
                                v-else
                                :title="t('pages.superadmin.professionnel.bookings_empty_title')"
                                :description="t('pages.superadmin.professionnel.bookings_empty_description')"
                            >
                                <template #icon>
                                    <CalendarDays class="h-4 w-4" aria-hidden="true" />
                                </template>
                            </KcEmptyState>
                        </KcCard>

                        <KcCard
                            v-if="props.employes?.length"
                            :title="t('pages.superadmin.professionnel.employees_title')"
                            :subtitle="t('pages.superadmin.professionnel.employees_subtitle')"
                        >
                            <ul class="space-y-3">
                                <li
                                    v-for="employe in props.employes"
                                    :key="employe.id"
                                    class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-kc-border p-4"
                                >
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-kc-text">{{ employe.nom }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">
                                            {{ employe.poste ?? '—' }} ·
                                            {{ employe.telephone ?? t('pages.superadmin.professionnel.phone_missing') }}
                                        </p>
                                    </div>
                                    <KcBadge :variant="statutVariant(employe.statut, 'abonnement')" dot>
                                        {{ statutLabel(employe.statut, 'abonnement') }}
                                    </KcBadge>
                                </li>
                            </ul>
                        </KcCard>
                    </div>

                    <!-- Colonne latérale : décision et indicateurs -->
                    <div class="space-y-8">
                        <KcCard
                            :title="t('pages.superadmin.professionnel.activity_title')"
                            :subtitle="t('pages.superadmin.professionnel.activity_subtitle')"
                        >
                            <div class="grid gap-4 sm:grid-cols-2">
                                <KcStat :label="t('pages.superadmin.professionnel.stat_bookings')" :value="props.activite?.commandes ?? '0'" tone="neutral">
                                    <template #icon>
                                        <CalendarDays class="h-4 w-4" aria-hidden="true" />
                                    </template>
                                </KcStat>

                                <KcStat :label="t('pages.superadmin.professionnel.stat_payments')" :value="props.activite?.paiements ?? '0'" tone="success">
                                    <template #icon>
                                        <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                                    </template>
                                </KcStat>

                                <KcStat :label="t('pages.superadmin.professionnel.stat_amount')" :value="props.activite?.montant_encaisse ?? '—'" tone="success" />

                                <KcStat :label="t('pages.superadmin.professionnel.stat_net')" :value="props.activite?.net_recu ?? '—'" tone="brand" />
                            </div>

                            <dl class="mt-5 space-y-2 border-t border-kc-border pt-4 text-sm leading-6">
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_commission') }}</dt>
                                    <dd class="text-right font-bold text-kc-success">{{ props.activite?.commission_generee ?? '—' }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_average_rating') }}</dt>
                                    <dd class="text-right text-kc-text-body">{{ props.activite?.note_moyenne ?? '—' }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="kc-label">{{ t('pages.superadmin.professionnel.label_employees') }}</dt>
                                    <dd class="text-right text-kc-text-body">{{ props.activite?.employes ?? '0' }}</dd>
                                </div>
                            </dl>
                        </KcCard>

                        <KcCard
                            :title="t('pages.superadmin.professionnel.points_title')"
                            :subtitle="t('pages.superadmin.professionnel.points_subtitle')"
                        >
                            <template v-if="props.points_a_completer?.length">
                                <ul class="space-y-2">
                                    <li
                                        v-for="point in props.points_a_completer"
                                        :key="point"
                                        class="flex items-start gap-2 text-sm leading-6 text-kc-text-body"
                                    >
                                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-kc-warning" aria-hidden="true" />
                                        {{ libelle(point) }}
                                    </li>
                                </ul>

                                <p class="mt-4 text-xs leading-5 text-kc-text-subtle">
                                    {{ t('pages.superadmin.professionnel.points_hint') }}
                                </p>
                            </template>

                            <p v-else class="flex items-center gap-2 text-sm font-semibold text-kc-success">
                                <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                                {{ t('pages.superadmin.professionnel.points_complete') }}
                            </p>
                        </KcCard>

                        <KcCard
                            :title="t('pages.superadmin.professionnel.employees_card_title')"
                            :subtitle="t('pages.superadmin.professionnel.employees_card_subtitle')"
                        >
                            <p class="flex items-center gap-2 text-sm text-kc-text-body">
                                <Users class="h-4 w-4 text-kc-text-faint" aria-hidden="true" />
                                {{ tc('pages.superadmin.professionnel.employees_attached', props.activite?.employes ?? 0) }}
                            </p>
                        </KcCard>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
