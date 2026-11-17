<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Scissors, Trash2, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcField from '@/Components/KcField.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcSelect from '@/Components/KcSelect.vue';
import KcTable from '@/Components/KcTable.vue';
import { pushToast } from '@/utils/toaster';

const props = defineProps({
    services: Array,
    accepteDomicile: Boolean,
});

const editingId = ref(null);
const pendingDeletion = ref(null);
const deletingId = ref(null);
const form = useForm({ nom_service: '', description: '', prix: '', duree_minutes: 30, type_service: 'salon' });

const fieldClass = 'w-full rounded-lg border-stone-300 bg-white px-4 py-3 text-sm text-stone-900 shadow-sm outline-none transition placeholder:text-stone-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10';

const catalogue = computed(() => props.services ?? []);

function resetForm() {
    form.reset();
    form.clearErrors();
    editingId.value = null;
}

function edit(service) {
    editingId.value = service.id;
    form.nom_service = service.nom;
    form.description = service.description ?? '';
    form.prix = service.prix;
    form.duree_minutes = service.duree;
    form.type_service = service.type;
}

function save() {
    const options = {
        preserveScroll: true,
        onSuccess: resetForm,
        onError: () => {
            // Les erreurs de validation restent affichees sous chaque champ.
        },
    };

    if (editingId.value) form.patch(route('prestataire.services.update', editingId.value), options);
    else form.post(route('prestataire.services.store'), options);
}

/**
 * Suppression : deux temps. La premiere demande une confirmation explicite,
 * la seconde execute l'action irreversible.
 */
function requestDeletion(service) {
    pendingDeletion.value = service;
}

function cancelDeletion() {
    pendingDeletion.value = null;
}

function confirmDeletion() {
    if (!pendingDeletion.value) {
        return;
    }

    deletingId.value = pendingDeletion.value.id;

    router.delete(route('prestataire.services.destroy', pendingDeletion.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            pendingDeletion.value = null;
        },
        onError: () => {
                pushToast('error', "La suppression du service a échoué. Réessayez dans un instant.");
            },
        onFinish: () => {
            deletingId.value = null;
        },
    });
}

function typeLabel(type) {
    return type === 'domicile' ? 'À domicile' : 'Au salon';
}

/**
 * Remonte le formulaire de creation pour ne pas laisser l'utilisateur bloque.
 */
function focusForm() {
    const cible = document.getElementById('formulaire-prestation');

    if (cible) {
        cible.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}
</script>

<template>
    <Head title="Mes prestations" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace prestataire"
                title="Mes prestations"
                subtitle="Définissez le prix en FCFA et le mode de réalisation de chaque service proposé."
            >
                <template #actions>
                    <KcButton :href="route('prestataire.dashboard')" variant="outline" size="lg">
                        Retour au tableau de bord
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <KcCard
                    :title="editingId ? 'Modifier la prestation' : 'Ajouter une prestation'"
                    subtitle="Définissez le prix en FCFA et le mode de réalisation."
                    featured
                >
                    <template #header>
                        <div class="flex w-full flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-black leading-tight text-stone-900">
                                    {{ editingId ? 'Modifier la prestation' : 'Ajouter une prestation' }}
                                </h2>
                                <p class="mt-1 text-sm leading-6 text-stone-600">Définissez le prix en FCFA et le mode de réalisation.</p>
                            </div>
                            <button
                                v-if="editingId"
                                type="button"
                                title="Annuler la modification"
                                aria-label="Annuler la modification"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-stone-300 bg-white text-stone-600 shadow-sm transition hover:bg-stone-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-stone-500/20"
                                @click="resetForm"
                            >
                                <X class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>
                    </template>

                    <form id="formulaire-prestation" class="grid gap-5 md:grid-cols-2 xl:grid-cols-3" @submit.prevent="save">
                        <KcField
                            label="Nom du service"
                            for="nom_service"
                            :error="form.errors.nom_service"
                            required
                        >
                            <input
                                id="nom_service"
                                v-model="form.nom_service"
                                name="nom_service"
                                type="text"
                                maxlength="120"
                                required
                                placeholder="Ex. Coupe femme"
                                :class="fieldClass"
                                :aria-invalid="form.errors.nom_service ? 'true' : undefined"
                            />
                        </KcField>

                        <KcField
                            label="Prix (FCFA)"
                            for="prix"
                            :error="form.errors.prix"
                            required
                        >
                            <input
                                id="prix"
                                v-model.number="form.prix"
                                name="prix"
                                type="number"
                                min="1"
                                step="1"
                                required
                                placeholder="15000"
                                :class="fieldClass"
                                :aria-invalid="form.errors.prix ? 'true' : undefined"
                            />
                        </KcField>

                        <KcField
                            label="Durée (minutes)"
                            for="duree_minutes"
                            :error="form.errors.duree_minutes"
                            required
                        >
                            <input
                                id="duree_minutes"
                                v-model.number="form.duree_minutes"
                                name="duree_minutes"
                                type="number"
                                min="5"
                                max="1440"
                                step="5"
                                required
                                placeholder="30"
                                :class="fieldClass"
                                :aria-invalid="form.errors.duree_minutes ? 'true' : undefined"
                            />
                        </KcField>

                        <KcSelect
                            v-model="form.type_service"
                            name="type_service"
                            label="Lieu de réalisation"
                            :error="form.errors.type_service"
                            required
                        >
                            <option value="salon">Au salon</option>
                            <option value="domicile" :disabled="!props.accepteDomicile">À domicile</option>
                        </KcSelect>

                        <KcField
                            class="md:col-span-2"
                            label="Description"
                            for="description"
                            :error="form.errors.description"
                        >
                            <textarea
                                id="description"
                                v-model="form.description"
                                name="description"
                                rows="2"
                                maxlength="2000"
                                placeholder="Décrivez brièvement la prestation…"
                                :class="`${fieldClass} leading-6`"
                                :aria-invalid="form.errors.description ? 'true' : undefined"
                            ></textarea>
                        </KcField>

                        <div class="flex items-end">
                            <KcButton type="submit" variant="primary" :loading="form.processing" :disabled="form.processing">
                                <Plus v-if="!editingId && !form.processing" class="h-4 w-4" aria-hidden="true" />
                                {{ form.processing ? 'Enregistrement…' : editingId ? 'Enregistrer les changements' : 'Ajouter le service' }}
                            </KcButton>
                        </div>
                    </form>

                    <p v-if="!props.accepteDomicile" class="mt-4 text-xs text-stone-500">
                        Les prestations à domicile sont désactivées dans votre profil.
                    </p>
                </KcCard>

                <section>
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <h2 class="text-lg font-black leading-tight text-stone-900">Mes prestations</h2>
                        <KcBadge variant="neutral">{{ catalogue.length }}</KcBadge>
                    </div>

                    <KcAlert
                        v-if="pendingDeletion"
                        variant="error"
                        title="Confirmer la suppression ?"
                        class="mt-4"
                    >
                        <p>
                            La prestation « {{ pendingDeletion.nom }} » sera définitivement supprimée de votre catalogue. Cette action est irréversible.
                        </p>
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <KcButton
                                variant="danger"
                                size="sm"
                                :loading="deletingId === pendingDeletion.id"
                                :disabled="deletingId !== null"
                                @click="confirmDeletion"
                            >
                                Confirmer la suppression ?
                            </KcButton>
                            <KcButton
                                variant="outline"
                                size="sm"
                                :disabled="deletingId !== null"
                                @click="cancelDeletion"
                            >
                                Annuler
                            </KcButton>
                        </div>
                    </KcAlert>

                    <template v-if="catalogue.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="mt-4 hidden md:block">
                            <KcTable caption="Liste de vos prestations">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Prestation</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Durée</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Lieu</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Prix</th>
                                        <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-stone-500">Actions</th>
                                    </tr>
                                </template>

                                <tr v-for="service in catalogue" :key="service.id" class="align-top">
                                    <td class="px-4 py-4">
                                        <p class="text-sm font-black text-stone-900">{{ service.nom }}</p>
                                        <p v-if="service.description" class="mt-1 max-w-sm text-sm leading-6 text-stone-600">
                                            {{ service.description }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-stone-700">{{ service.duree }} min</td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="service.type === 'domicile' ? 'amber' : 'rose'">
                                            {{ typeLabel(service.type) }}
                                        </KcBadge>
                                    </td>
                                    <td class="px-4 py-4 text-sm font-black text-stone-900">{{ service.prix_formate }}</td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <button
                                                type="button"
                                                :title="`Modifier ${service.nom}`"
                                                :aria-label="`Modifier ${service.nom}`"
                                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-stone-300 bg-white text-stone-600 shadow-sm transition hover:border-rose-300 hover:text-rose-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/20"
                                                @click="edit(service)"
                                            >
                                                <Pencil class="h-4 w-4" aria-hidden="true" />
                                            </button>
                                            <button
                                                type="button"
                                                :title="`Supprimer ${service.nom}`"
                                                :aria-label="`Supprimer ${service.nom}`"
                                                :disabled="deletingId !== null"
                                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-stone-300 bg-white text-stone-600 shadow-sm transition hover:border-rose-300 hover:text-rose-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/20 disabled:opacity-60"
                                                @click="requestDeletion(service)"
                                            >
                                                <Trash2 class="h-4 w-4" aria-hidden="true" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="mt-4 space-y-4 md:hidden">
                            <article
                                v-for="service in catalogue"
                                :key="service.id"
                                class="rounded-lg border border-stone-200 bg-white p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <h3 class="text-base font-black text-stone-900">{{ service.nom }}</h3>
                                    <span class="text-sm font-black text-stone-900">{{ service.prix_formate }}</span>
                                </div>

                                <p v-if="service.description" class="mt-2 text-sm leading-6 text-stone-600">
                                    {{ service.description }}
                                </p>

                                <div class="mt-3 flex flex-wrap items-center gap-3">
                                    <span class="text-xs text-stone-500">{{ service.duree }} min</span>
                                    <KcBadge :variant="service.type === 'domicile' ? 'amber' : 'rose'">
                                        {{ typeLabel(service.type) }}
                                    </KcBadge>
                                </div>

                                <div class="mt-4 flex items-center gap-2">
                                    <KcButton variant="outline" size="sm" @click="edit(service)">
                                        <Pencil class="h-4 w-4" aria-hidden="true" />
                                        Modifier
                                    </KcButton>
                                    <KcButton
                                        variant="danger"
                                        size="sm"
                                        :disabled="deletingId !== null"
                                        @click="requestDeletion(service)"
                                    >
                                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                                        Supprimer
                                    </KcButton>
                                </div>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        class="mt-4"
                        title="Aucune prestation"
                        description="Vous n’avez pas encore ajouté de prestation. Créez votre première offre pour être visible par les clients."
                    >
                        <template #icon>
                            <Scissors class="h-4 w-4" aria-hidden="true" />
                        </template>
                        <template #action>
                            <KcButton variant="primary" size="lg" @click="focusForm">
                                <Plus class="h-4 w-4" aria-hidden="true" />
                                Ajouter une prestation
                            </KcButton>
                        </template>
                    </KcEmptyState>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
