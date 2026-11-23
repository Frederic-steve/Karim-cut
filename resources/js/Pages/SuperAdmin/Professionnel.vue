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
import { ref } from 'vue';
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
                pushToast('error', "La mise à jour du profil professionnel a échoué. Réessayez dans un instant.");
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
    <Head title="Fiche du professionnel" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace super administration"
                :title="props.professionnel?.nom ?? 'Professionnel'"
                :subtitle="`${props.professionnel?.metier ?? ''} · ${props.professionnel?.ville ?? 'Ville non renseignée'} · inscrit le ${props.professionnel?.inscrit ?? '—'}`"
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.professionnels.index')">
                        <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                        Tous les professionnels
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
                    title="Profil en attente de validation"
                >
                    <p>
                        Vérifiez les informations ci-dessous (identité, contact, localisation, prestations) avant d'approuver le profil.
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
                            Valider le profil
                        </KcButton>

                        <KcButton
                            type="button"
                            variant="danger"
                            :disabled="busy"
                            @click="requestRefusal"
                        >
                            <X class="h-4 w-4" aria-hidden="true" />
                            Refuser le profil
                        </KcButton>
                    </div>
                </KcAlert>

                <KcAlert
                    v-else
                    :variant="props.professionnel?.statut === 'valide' ? 'success' : 'error'"
                    :title="`Profil ${props.professionnel?.statut_libelle?.toLowerCase() ?? ''}`"
                >
                    <p>
                        <template v-if="props.professionnel?.statut === 'valide'">
                            Ce profil est visible par les clients. Une nouvelle validation n'est plus possible : la fiche reste consultable.
                        </template>
                        <template v-else>
                            Ce profil a été refusé : il n'est pas visible par les clients et ne peut plus être validé.
                        </template>
                    </p>
                </KcAlert>

                <KcAlert
                    v-if="pendingRefusal"
                    variant="error"
                    title="Confirmer le refus ?"
                >
                    <p>
                        Le profil de {{ props.professionnel?.nom }} sera refusé et ne pourra plus être validé. Cette action est irréversible.
                    </p>

                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <KcButton
                            variant="danger"
                            size="sm"
                            :loading="busy"
                            :disabled="busy"
                            @click="confirmRefusal"
                        >
                            Confirmer le refus ?
                        </KcButton>
                        <KcButton
                            variant="outline"
                            size="sm"
                            :disabled="busy"
                            @click="cancelRefusal"
                        >
                            Annuler
                        </KcButton>
                    </div>
                </KcAlert>

                <div class="grid gap-10 lg:grid-cols-[minmax(0,1.65fr)_minmax(18rem,0.85fr)]">
                    <!-- Colonne principale : le dossier complet -->
                    <div class="min-w-0 space-y-8">

                        <KcCard title="Identité du compte" subtitle="Informations du compte de connexion.">
                            <div class="flex flex-wrap items-center gap-5">
                                <KcAvatar :name="props.professionnel?.nom" :src="props.professionnel?.photo_vitrine" size="xl" />

                                <dl class="grid flex-1 gap-x-8 gap-y-4 sm:grid-cols-2">
                                    <div>
                                        <dt class="kc-label">Nom du salon</dt>
                                        <dd class="mt-1 text-sm font-bold text-kc-text">{{ props.professionnel?.nom_salon ?? '—' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="kc-label">Métier</dt>
                                        <dd class="mt-1 text-sm font-bold text-kc-text">{{ props.professionnel?.metier }}</dd>
                                    </div>
                                    <div>
                                        <dt class="kc-label">E-mail</dt>
                                        <dd class="mt-1 flex items-center gap-2 text-sm text-kc-text-body">
                                            <Mail class="h-4 w-4 shrink-0 text-kc-text-faint" aria-hidden="true" />
                                            <span class="break-all">{{ props.professionnel?.email }}</span>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="kc-label">Téléphone</dt>
                                        <dd class="mt-1 flex items-center gap-2 text-sm text-kc-text-body">
                                            <Phone class="h-4 w-4 shrink-0 text-kc-text-faint" aria-hidden="true" />
                                            {{ props.professionnel?.telephone ?? '—' }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="kc-label">E-mail vérifié</dt>
                                        <dd class="mt-1">
                                            <KcBadge :variant="props.professionnel?.email_verifie ? 'emerald' : 'amber'" dot>
                                                {{ props.professionnel?.email_verifie ? 'Vérifié' : 'Non vérifié' }}
                                            </KcBadge>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="kc-label">Compte</dt>
                                        <dd class="mt-1">
                                            <KcBadge :variant="props.professionnel?.actif ? 'emerald' : 'rose'" dot>
                                                {{ props.professionnel?.actif ? 'Actif' : 'Suspendu' }}
                                            </KcBadge>
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        </KcCard>

                        <KcCard title="Localisation du salon" subtitle="Où le professionnel reçoit ses clients.">
                            <dl class="grid gap-x-8 gap-y-4 sm:grid-cols-2">
                                <div>
                                    <dt class="kc-label">Ville</dt>
                                    <dd class="mt-1 text-sm text-kc-text">{{ props.professionnel?.ville ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="kc-label">Quartier</dt>
                                    <dd class="mt-1 text-sm text-kc-text">{{ props.professionnel?.quartier ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="kc-label">Adresse du salon</dt>
                                    <dd class="mt-1 text-sm text-kc-text">{{ props.professionnel?.adresse_salon ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="kc-label">Téléphone du salon</dt>
                                    <dd class="mt-1 text-sm text-kc-text">{{ props.professionnel?.telephone_salon ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="kc-label">Déplacements à domicile</dt>
                                    <dd class="mt-1">
                                        <KcBadge :variant="props.professionnel?.accepte_domicile ? 'emerald' : 'stone'" dot>
                                            {{ props.professionnel?.accepte_domicile ? 'Accepte' : 'Salon uniquement' }}
                                        </KcBadge>
                                    </dd>
                                </div>
                                <div>
                                    <dt class="kc-label">Adresse du compte</dt>
                                    <dd class="mt-1 flex items-start gap-2 text-sm text-kc-text">
                                        <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-kc-text-faint" aria-hidden="true" />
                                        {{ props.professionnel?.adresse ?? '—' }}
                                    </dd>
                                </div>
                            </dl>
                        </KcCard>

                        <KcCard title="Présentation" subtitle="Ce que les clients lisent sur la vitrine publique.">
                            <p class="whitespace-pre-line text-sm leading-7 text-kc-text-body">
                                {{ props.professionnel?.bio ?? 'Aucune présentation renseignée.' }}
                            </p>
                        </KcCard>

                        <KcCard
                            v-if="props.professionnel?.photos?.length"
                            title="Galerie du salon"
                            subtitle="Photos publiées sur la vitrine."
                        >
                            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                                <img
                                    v-for="(photo, index) in props.professionnel.photos"
                                    :key="index"
                                    :src="photo"
                                    :alt="`Photo du salon ${index + 1}`"
                                    class="aspect-[4/3] w-full rounded-lg border border-kc-border object-cover"
                                    loading="lazy"
                                />
                            </div>
                        </KcCard>

                        <KcCard title="Prestations proposées" subtitle="Catalogue visible par les clients.">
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
                                            class="flex h-16 w-16 shrink-0 items-center justify-center rounded-lg bg-kc-surface-3 text-kc-text-faint"
                                        >
                                            <Scissors class="h-6 w-6" aria-hidden="true" />
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-bold text-kc-text">{{ service.nom }}</p>
                                            <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ service.description ?? 'Aucune description.' }}</p>
                                            <p class="mt-1 text-xs text-kc-text-subtle">
                                                {{ service.type }} · {{ service.duree }} min
                                            </p>
                                        </div>

                                        <p class="text-sm font-black text-kc-text">{{ service.prix }}</p>
                                    </li>
                                </ul>
                            </template>

                            <KcEmptyState
                                v-else
                                title="Aucune prestation enregistrée"
                                description="Ce professionnel n'a encore publié aucune prestation."
                            >
                                <template #icon>
                                    <Scissors class="h-4 w-4" aria-hidden="true" />
                                </template>
                            </KcEmptyState>
                        </KcCard>

                        <KcCard title="Avis clients" :subtitle="`${props.activite?.nombre_avis ?? 0} avis — moyenne ${props.activite?.note_moyenne ?? '—'}`">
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
                                            <span class="sr-only">{{ avis.note }} sur 5</span>
                                        </p>

                                        <p class="mt-2 text-sm leading-6 text-kc-text-body">{{ avis.commentaire ?? '—' }}</p>
                                    </li>
                                </ul>
                            </template>

                            <KcEmptyState
                                v-else
                                title="Aucun avis"
                                description="Les avis laissés par les clients s'afficheront ici."
                            >
                                <template #icon>
                                    <Star class="h-4 w-4" aria-hidden="true" />
                                </template>
                            </KcEmptyState>
                        </KcCard>

                        <KcCard title="Réservations récentes" subtitle="Dernières demandes reçues par le professionnel.">
                            <template v-if="props.commandes?.length">
                                <KcTable caption="Réservations récentes" dense>
                                    <template #head>
                                        <tr>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Client</th>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Prestation</th>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Date</th>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Montant</th>
                                            <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Statut</th>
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
                                            <span class="mt-1 block text-xs text-kc-text-subtle">{{ commande.lieu }}</span>
                                        </td>
                                        <td class="px-3 py-4 text-sm text-kc-text-muted">{{ commande.date }}</td>
                                        <td class="px-3 py-4 text-sm font-bold text-kc-text">{{ commande.montant }}</td>
                                        <td class="px-3 py-4">
                                            <KcBadge :variant="commande.statut_variant" dot>
                                                {{ commande.statut_libelle }}
                                            </KcBadge>
                                        </td>
                                    </tr>
                                </KcTable>
                            </template>

                            <KcEmptyState
                                v-else
                                title="Aucune réservation"
                                description="Ce professionnel n'a pas encore reçu de demande de rendez-vous."
                            >
                                <template #icon>
                                    <CalendarDays class="h-4 w-4" aria-hidden="true" />
                                </template>
                            </KcEmptyState>
                        </KcCard>

                        <KcCard v-if="props.employes?.length" title="Employés du salon" subtitle="Comptes liés au salon.">
                            <ul class="space-y-3">
                                <li
                                    v-for="employe in props.employes"
                                    :key="employe.id"
                                    class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-kc-border p-4"
                                >
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-kc-text">{{ employe.nom }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">
                                            {{ employe.poste ?? '—' }} · {{ employe.telephone ?? 'sans téléphone' }}
                                        </p>
                                    </div>
                                    <KcBadge :variant="employe.statut === 'actif' ? 'emerald' : 'stone'" dot>
                                        {{ employe.statut === 'actif' ? 'Actif' : employe.statut ?? '—' }}
                                    </KcBadge>
                                </li>
                            </ul>
                        </KcCard>
                    </div>

                    <!-- Colonne latérale : décision et indicateurs -->
                    <div class="space-y-8">
                        <KcCard title="Activité du professionnel" subtitle="Chiffres depuis la création du compte.">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <KcStat label="Réservations" :value="props.activite?.commandes ?? '0'" tone="neutral">
                                    <template #icon>
                                        <CalendarDays class="h-4 w-4" aria-hidden="true" />
                                    </template>
                                </KcStat>

                                <KcStat label="Paiements encaissés" :value="props.activite?.paiements ?? '0'" tone="success">
                                    <template #icon>
                                        <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                                    </template>
                                </KcStat>

                                <KcStat label="Montant encaissé" :value="props.activite?.montant_encaisse ?? '—'" tone="success" />

                                <KcStat label="Net reversé" :value="props.activite?.net_recu ?? '—'" tone="brand" />
                            </div>

                            <dl class="mt-5 space-y-2 border-t border-kc-border pt-4 text-sm leading-6">
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="kc-label">Commission générée</dt>
                                    <dd class="text-right font-bold text-kc-success">{{ props.activite?.commission_generee ?? '—' }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="kc-label">Note moyenne</dt>
                                    <dd class="text-right text-kc-text-body">{{ props.activite?.note_moyenne ?? '—' }}</dd>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="kc-label">Employés</dt>
                                    <dd class="text-right text-kc-text-body">{{ props.activite?.employes ?? '0' }}</dd>
                                </div>
                            </dl>
                        </KcCard>

                        <KcCard title="Points à compléter" subtitle="Informations manquantes sur la fiche.">
                            <template v-if="props.points_a_completer?.length">
                                <ul class="space-y-2">
                                    <li
                                        v-for="point in props.points_a_completer"
                                        :key="point"
                                        class="flex items-start gap-2 text-sm leading-6 text-kc-text-body"
                                    >
                                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-500" aria-hidden="true" />
                                        {{ point }}
                                    </li>
                                </ul>

                                <p class="mt-4 text-xs leading-5 text-kc-text-subtle">
                                    Le profil reste consultable par le professionnel : il peut compléter sa fiche à tout moment.
                                </p>
                            </template>

                            <p v-else class="flex items-center gap-2 text-sm font-semibold text-kc-success">
                                <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                                Toutes les informations essentielles sont renseignées.
                            </p>
                        </KcCard>

                        <KcCard title="Employés" subtitle="Comptes rattachés au salon.">
                            <p class="flex items-center gap-2 text-sm text-kc-text-body">
                                <Users class="h-4 w-4 text-kc-text-faint" aria-hidden="true" />
                                {{ props.activite?.employes ?? 0 }} employé(s) rattaché(s) au salon.
                            </p>
                        </KcCard>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
