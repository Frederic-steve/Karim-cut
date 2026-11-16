<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2, X } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps({
    services: Array,
    accepteDomicile: Boolean,
});

const page = usePage();
const editingId = ref(null);
const form = useForm({ nom_service: '', description: '', prix: '', duree_minutes: 30, type_service: 'salon' });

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
    const options = { preserveScroll: true, onSuccess: resetForm };
    if (editingId.value) form.patch(route('prestataire.services.update', editingId.value), options);
    else form.post(route('prestataire.services.store'), options);
}

function remove(service) {
    if (window.confirm(`Supprimer la prestation « ${service.nom} » ?`)) {
        form.delete(route('prestataire.services.destroy', service.id), { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Services" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Mes services</h2>
                <Link :href="route('prestataire.dashboard')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Retour</Link>
            </div>
        </template>

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <p v-if="page.props.flash?.success" role="status" class="mb-6 border-l-2 border-emerald-600 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ page.props.flash.success }}</p>

            <section class="border-b border-stone-200 pb-8">
                <div class="mb-5 flex items-center justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-bold text-stone-900">{{ editingId ? 'Modifier la prestation' : 'Ajouter une prestation' }}</h3>
                        <p class="mt-1 text-sm text-stone-500">Définissez le prix en FCFA et le mode de réalisation.</p>
                    </div>
                    <button v-if="editingId" type="button" title="Annuler la modification" class="rounded-lg border border-stone-300 p-2 text-stone-600 hover:bg-stone-100" @click="resetForm"><X class="h-4 w-4" aria-hidden="true" /></button>
                </div>
                <form class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" @submit.prevent="save">
                    <label class="text-sm font-semibold text-stone-700">Nom du service
                        <input v-model="form.nom_service" required maxlength="120" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500" />
                        <span v-if="form.errors.nom_service" class="mt-1 block text-rose-700">{{ form.errors.nom_service }}</span>
                    </label>
                    <label class="text-sm font-semibold text-stone-700">Prix (FCFA)
                        <input v-model.number="form.prix" required type="number" min="1" step="1" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500" />
                        <span v-if="form.errors.prix" class="mt-1 block text-rose-700">{{ form.errors.prix }}</span>
                    </label>
                    <label class="text-sm font-semibold text-stone-700">Durée (minutes)
                        <input v-model.number="form.duree_minutes" required type="number" min="5" max="1440" step="5" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500" />
                        <span v-if="form.errors.duree_minutes" class="mt-1 block text-rose-700">{{ form.errors.duree_minutes }}</span>
                    </label>
                    <label class="text-sm font-semibold text-stone-700">Lieu de réalisation
                        <select v-model="form.type_service" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500">
                            <option value="salon">Au salon</option>
                            <option value="domicile" :disabled="!props.accepteDomicile">À domicile</option>
                        </select>
                        <span v-if="form.errors.type_service" class="mt-1 block text-rose-700">{{ form.errors.type_service }}</span>
                    </label>
                    <label class="text-sm font-semibold text-stone-700 md:col-span-2">Description
                        <textarea v-model="form.description" rows="2" maxlength="2000" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500"></textarea>
                        <span v-if="form.errors.description" class="mt-1 block text-rose-700">{{ form.errors.description }}</span>
                    </label>
                    <div class="flex items-end">
                        <button type="submit" :disabled="form.processing" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-stone-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-stone-700 disabled:opacity-50"><Plus v-if="!editingId" class="h-4 w-4" aria-hidden="true" />{{ form.processing ? 'Enregistrement…' : editingId ? 'Enregistrer les changements' : 'Ajouter le service' }}</button>
                    </div>
                </form>
                <p v-if="!props.accepteDomicile" class="mt-3 text-xs text-stone-500">Les prestations à domicile sont désactivées dans votre profil.</p>
            </section>

            <section class="pt-8">
                <h3 class="text-lg font-bold text-stone-900">Mes prestations <span class="ml-1 text-sm font-normal text-stone-500">{{ props.services.length }}</span></h3>
                <div v-if="props.services.length" class="mt-4 divide-y divide-stone-200 border-y border-stone-200 bg-white">
                    <div v-for="service in props.services" :key="service.id" class="flex flex-col gap-4 py-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-bold text-stone-900">{{ service.nom }}</p>
                            <p class="mt-1 text-sm capitalize text-stone-500">{{ service.duree }} min · {{ service.type === 'domicile' ? 'À domicile' : 'Au salon' }}</p>
                            <p v-if="service.description" class="mt-1 text-sm text-stone-600">{{ service.description }}</p>
                        </div>
                        <div class="flex items-center justify-between gap-4 sm:justify-end">
                            <span class="font-bold text-stone-900">{{ service.prix_formate }}</span>
                            <button type="button" :title="`Modifier ${service.nom}`" class="rounded-lg border border-stone-300 p-2 text-stone-600 hover:border-rose-400 hover:text-rose-700" @click="edit(service)"><Pencil class="h-4 w-4" aria-hidden="true" /></button>
                            <button type="button" :title="`Supprimer ${service.nom}`" class="rounded-lg border border-stone-300 p-2 text-stone-600 hover:border-rose-400 hover:text-rose-700" @click="remove(service)"><Trash2 class="h-4 w-4" aria-hidden="true" /></button>
                        </div>
                    </div>
                </div>
                <p v-else class="border-b border-stone-200 py-10 text-center text-sm text-stone-500">Vous n’avez pas encore ajouté de prestation.</p>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
