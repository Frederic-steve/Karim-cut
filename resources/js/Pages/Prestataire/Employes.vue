<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2, UserPlus, Users, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { soumettreFormulaire } from '@/utils/formulaire.js';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcCheckbox from '@/Components/KcCheckbox.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcField from '@/Components/KcField.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcSelect from '@/Components/KcSelect.vue';
import KcTable from '@/Components/KcTable.vue';

const props = defineProps({
    employes: Array,
    services: Array,
});

const editingId = ref(null);
const pendingDeletion = ref(null);
const deletingId = ref(null);

const fieldClass = 'w-full rounded-lg border-kc-border-strong bg-kc-surface px-4 py-3 text-sm text-kc-text shadow-sm outline-none transition placeholder:text-kc-text-faint focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/10';

const form = useForm({
    nom: '',
    poste: '',
    telephone: '',
    statut: 'actif',
    services: [],
    email: '',
    password: '',
    password_confirmation: '',
    photo: null,
});

const catalogue = computed(() => props.employes ?? []);
const prestations = computed(() => props.services ?? []);
const photoPreview = ref(null);

function resetForm() {
    form.reset();
    form.clearErrors();
    editingId.value = null;
    photoPreview.value = null;
}

function edit(employe) {
    editingId.value = employe.id;
    form.nom = employe.nom;
    form.poste = employe.poste;
    form.telephone = employe.telephone ?? '';
    form.statut = employe.statut;
    form.services = [...(employe.services ?? [])];
    form.email = employe.email ?? '';
    form.password = '';
    form.password_confirmation = '';
    form.photo = null;
    photoPreview.value = employe.photo ?? null;
    form.clearErrors();
}

function onPhotoChange(event) {
    const file = event.target.files?.[0] ?? null;
    form.photo = file;
    photoPreview.value = file ? URL.createObjectURL(file) : null;
}

function toggleService(serviceId, checked) {
    const id = Number(serviceId);

    if (checked) {
        if (!form.services.includes(id)) {
            form.services = [...form.services, id];
        }

        return;
    }

    form.services = form.services.filter((idService) => idService !== id);
}

function save() {
    const options = {
        preserveScroll: true,
        onSuccess: resetForm,
    };

    if (editingId.value) {
        soumettreFormulaire(form, route('prestataire.employes.update', editingId.value), { ...options, method: 'PATCH' });

        return;
    }

    soumettreFormulaire(form, route('prestataire.employes.store'), { ...options, method: 'POST' });
}

/**
 * Suppression : deux temps. La premiere demande une confirmation explicite,
 * la seconde execute l'action irreversible.
 */
function requestDeletion(employe) {
    pendingDeletion.value = employe;
}

function cancelDeletion() {
    pendingDeletion.value = null;
}

function confirmDeletion() {
    if (!pendingDeletion.value) {
        return;
    }

    deletingId.value = pendingDeletion.value.id;

    router.delete(route('prestataire.employes.destroy', pendingDeletion.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            pendingDeletion.value = null;
        },
        onFinish: () => {
            deletingId.value = null;
        },
    });
}

function statutVariant(statut) {
    return statut === 'actif' ? 'emerald' : 'stone';
}

function scrollForm() {
    const cible = document.getElementById('formulaire-employe');

    if (cible) {
        cible.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}
</script>

<template>
    <Head title="Mes employés" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace professionnel"
                title="Mes employés"
                subtitle="Ajoutez les collaborateurs de votre salon et précisez les prestations que chacun peut réaliser."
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
                    :title="editingId ? 'Modifier l’employé' : 'Ajouter un employé'"
                    subtitle="Nom, poste et prestations autorisées."
                    featured
                >
                    <template #header>
                        <div class="flex w-full flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-black leading-tight text-kc-text">
                                    {{ editingId ? 'Modifier l’employé' : 'Ajouter un employé' }}
                                </h2>
                                <p class="mt-1 text-sm leading-6 text-kc-text-muted">Nom, poste et prestations autorisées.</p>
                            </div>
                            <button
                                v-if="editingId"
                                type="button"
                                title="Annuler la modification"
                                aria-label="Annuler la modification"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-kc-border-strong bg-kc-surface text-kc-text-muted shadow-sm transition hover:bg-kc-surface-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20"
                                @click="resetForm"
                            >
                                <X class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>
                    </template>

                    <form id="formulaire-employe" class="grid gap-5 md:grid-cols-2 xl:grid-cols-3" enctype="multipart/form-data" @submit.prevent="save">
                        <KcField label="Nom complet" for="nom" :error="form.errors.nom" required>
                            <input
                                id="nom"
                                v-model="form.nom"
                                name="nom"
                                type="text"
                                maxlength="120"
                                required
                                placeholder="Ex. Awa Fotso"
                                :class="fieldClass"
                                :aria-invalid="form.errors.nom ? 'true' : undefined"
                            />
                        </KcField>

                        <KcField label="Poste" for="poste" :error="form.errors.poste" required>
                            <input
                                id="poste"
                                v-model="form.poste"
                                name="poste"
                                type="text"
                                maxlength="80"
                                required
                                placeholder="Ex. Coiffeuse"
                                :class="fieldClass"
                                :aria-invalid="form.errors.poste ? 'true' : undefined"
                            />
                        </KcField>

                        <KcField label="Téléphone" for="telephone" :error="form.errors.telephone">
                            <input
                                id="telephone"
                                v-model="form.telephone"
                                name="telephone"
                                type="tel"
                                maxlength="30"
                                placeholder="Ex. 6 99 12 34 56"
                                :class="fieldClass"
                                :aria-invalid="form.errors.telephone ? 'true' : undefined"
                            />
                        </KcField>

                        <KcSelect
                            v-model="form.statut"
                            name="statut"
                            label="Statut"
                            :error="form.errors.statut"
                            required
                        >
                            <option value="actif">Actif</option>
                            <option value="inactif">Inactif</option>
                        </KcSelect>

                        <KcField label="Photo" for="photo" :error="form.errors.photo" hint="JPEG, PNG ou WebP · 5 Mo maximum.">
                            <input
                                id="photo"
                                name="photo"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full rounded-lg border-kc-border-strong bg-kc-surface px-4 py-3 text-sm text-kc-text-muted shadow-sm transition file:mr-3 file:rounded-lg file:border-0 file:bg-kc-surface-3 file:px-3 file:py-2 file:text-sm file:font-bold file:text-kc-text-body hover:file:bg-kc-surface-4"
                                @change="onPhotoChange"
                            />
                            <img
                                v-if="photoPreview"
                                :src="photoPreview"
                                alt="Aperçu de la photo de l’employé"
                                class="mt-3 h-20 w-20 rounded-lg object-cover"
                            />
                        </KcField>

                        <fieldset class="md:col-span-2 xl:col-span-3">
                            <legend class="text-sm font-bold text-kc-text">Prestations autorisées</legend>
                            <p class="mt-1 text-xs text-kc-text-subtle">
                                Aucune prestation cochée : l’employé peut réaliser toutes les prestations du salon.
                            </p>

                            <div v-if="prestations.length" class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                <KcCheckbox
                                    v-for="service in prestations"
                                    :key="service.id"
                                    :model-value="form.services.includes(Number(service.id))"
                                    :label="service.nom"
                                    @update:model-value="toggleService(service.id, $event)"
                                />
                            </div>

                            <p v-else class="mt-3 text-sm text-kc-text-subtle">
                                Aucune prestation enregistrée : ajoutez d’abord des prestations à votre catalogue.
                            </p>

                            <p v-if="form.errors.services" class="mt-2 text-sm text-kc-danger">
                                {{ form.errors.services }}
                            </p>
                        </fieldset>

                        <div class="md:col-span-2 xl:col-span-3">
                            <p class="text-sm font-bold text-kc-text">Accès à l’espace employé (facultatif)</p>
                            <p class="mt-1 text-xs text-kc-text-subtle">
                                Renseignez une adresse e-mail et un mot de passe pour que la personne puisse consulter son agenda et les réservations qui lui sont confiées.
                            </p>

                            <div class="mt-3 grid gap-5 md:grid-cols-3">
                                <KcField label="Adresse e-mail" for="email" :error="form.errors.email">
                                    <input
                                        id="email"
                                        v-model="form.email"
                                        name="email"
                                        type="email"
                                        maxlength="255"
                                        autocomplete="off"
                                        placeholder="employe@salon.cm"
                                        :class="fieldClass"
                                        :aria-invalid="form.errors.email ? 'true' : undefined"
                                    />
                                </KcField>

                                <KcField label="Mot de passe" for="password" :error="form.errors.password" hint="8 caractères minimum.">
                                    <input
                                        id="password"
                                        v-model="form.password"
                                        name="password"
                                        type="password"
                                        minlength="8"
                                        autocomplete="new-password"
                                        :class="fieldClass"
                                        :aria-invalid="form.errors.password ? 'true' : undefined"
                                    />
                                </KcField>

                                <KcField label="Confirmation du mot de passe" for="password_confirmation" :error="form.errors.password_confirmation">
                                    <input
                                        id="password_confirmation"
                                        v-model="form.password_confirmation"
                                        name="password_confirmation"
                                        type="password"
                                        minlength="8"
                                        autocomplete="new-password"
                                        :class="fieldClass"
                                        :aria-invalid="form.errors.password_confirmation ? 'true' : undefined"
                                    />
                                </KcField>
                            </div>
                        </div>

                        <div class="flex items-end">
                            <KcButton type="submit" variant="primary" :loading="form.processing" :disabled="form.processing">
                                <Plus v-if="!editingId && !form.processing" class="h-4 w-4" aria-hidden="true" />
                                {{ form.processing ? 'Enregistrement…' : editingId ? 'Enregistrer les changements' : 'Ajouter l’employé' }}
                            </KcButton>
                        </div>
                    </form>
                </KcCard>

                <section>
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <h2 class="text-lg font-black leading-tight text-kc-text">Mon équipe</h2>
                        <KcBadge variant="neutral">{{ catalogue.length }}</KcBadge>
                    </div>

                    <KcAlert
                        v-if="pendingDeletion"
                        variant="error"
                        title="Confirmer la suppression ?"
                        class="mt-4"
                    >
                        <p>
                            La fiche de « {{ pendingDeletion.nom }} » sera définitivement supprimée. Cette action est irréversible.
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
                            <KcTable caption="Liste de vos employés">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Employé</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Prestations</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Accès</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Statut</th>
                                        <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Actions</th>
                                    </tr>
                                </template>

                                <tr v-for="employe in catalogue" :key="employe.id" class="align-top">
                                    <td class="px-4 py-4">
                                        <div class="flex items-center gap-3">
                                            <img
                                                v-if="employe.photo"
                                                :src="employe.photo"
                                                :alt="`Photo de ${employe.nom}`"
                                                class="h-10 w-10 shrink-0 rounded-full object-cover"
                                            />
                                            <span
                                                v-else
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-kc-surface-3 text-xs font-black text-kc-text-muted"
                                                aria-hidden="true"
                                            >
                                                {{ employe.nom.slice(0, 2).toUpperCase() }}
                                            </span>
                                            <div>
                                                <p class="text-sm font-black text-kc-text">{{ employe.nom }}</p>
                                                <p class="text-xs text-kc-text-subtle">
                                                    {{ employe.poste }}<template v-if="employe.telephone"> · {{ employe.telephone }}</template>
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-body">
                                        <template v-if="employe.toutes_prestations">Toutes les prestations</template>
                                        <template v-else>{{ employe.services.length }} prestation(s)</template>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-body">
                                        <template v-if="employe.a_un_compte">Compte créé</template>
                                        <template v-else>Sans accès personnel</template>
                                    </td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="statutVariant(employe.statut)" dot>
                                            {{ employe.statut === 'actif' ? 'Actif' : 'Inactif' }}
                                        </KcBadge>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <button
                                                type="button"
                                                :title="`Modifier ${employe.nom}`"
                                                :aria-label="`Modifier ${employe.nom}`"
                                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-kc-border-strong bg-kc-surface text-kc-text-muted shadow-sm transition hover:border-kc-accent-border hover:text-kc-accent focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20"
                                                @click="edit(employe)"
                                            >
                                                <Pencil class="h-4 w-4" aria-hidden="true" />
                                            </button>
                                            <button
                                                type="button"
                                                :title="`Supprimer ${employe.nom}`"
                                                :aria-label="`Supprimer ${employe.nom}`"
                                                :disabled="deletingId !== null"
                                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-kc-border-strong bg-kc-surface text-kc-text-muted shadow-sm transition hover:border-kc-accent-border hover:text-kc-accent focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20 disabled:opacity-60"
                                                @click="requestDeletion(employe)"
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
                                v-for="employe in catalogue"
                                :key="employe.id"
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <img
                                            v-if="employe.photo"
                                            :src="employe.photo"
                                            :alt="`Photo de ${employe.nom}`"
                                            class="h-10 w-10 rounded-full object-cover"
                                        />
                                        <div>
                                            <h3 class="text-base font-black text-kc-text">{{ employe.nom }}</h3>
                                            <p class="text-xs text-kc-text-subtle">{{ employe.poste }}</p>
                                        </div>
                                    </div>
                                    <KcBadge :variant="statutVariant(employe.statut)" dot>
                                        {{ employe.statut === 'actif' ? 'Actif' : 'Inactif' }}
                                    </KcBadge>
                                </div>

                                <p class="mt-3 text-sm text-kc-text-muted">
                                    <template v-if="employe.toutes_prestations">Toutes les prestations</template>
                                    <template v-else>{{ employe.services.length }} prestation(s) autorisée(s)</template>
                                </p>

                                <div class="mt-4 flex items-center gap-2">
                                    <KcButton variant="outline" size="sm" @click="edit(employe)">
                                        <Pencil class="h-4 w-4" aria-hidden="true" />
                                        Modifier
                                    </KcButton>
                                    <KcButton
                                        variant="danger"
                                        size="sm"
                                        :disabled="deletingId !== null"
                                        @click="requestDeletion(employe)"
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
                        title="Aucun employé"
                        description="Ajoutez vos collaborateurs pour qu’ils apparaissent dans le choix de l’employé lors des réservations."
                    >
                        <template #icon>
                            <Users class="h-4 w-4" aria-hidden="true" />
                        </template>
                        <template #action>
                            <KcButton variant="primary" size="lg" @click="scrollForm">
                                <UserPlus class="h-4 w-4" aria-hidden="true" />
                                Ajouter un employé
                            </KcButton>
                        </template>
                    </KcEmptyState>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
