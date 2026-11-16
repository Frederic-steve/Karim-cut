<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { formatCurrency } from '@/utils/currency';

const props = defineProps({
    prestataires: Object,
    filters: Object,
});

const form = useForm({ ...props.filters });

function search() {
    form.get(route('client.recherche'), { preserveState: true, preserveScroll: true });
}

function followPage(url) {
    if (url) router.visit(url, { preserveScroll: true });
}
</script>

<template>
    <Head title="Recherche" />

    <PublicLayout>
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="mb-8 flex flex-col justify-between gap-3 border-b border-stone-200 pb-6 sm:flex-row sm:items-end">
                <div><p class="text-xs font-bold uppercase tracking-[0.18em] text-rose-700">Annuaire professionnel</p><h1 class="mt-2 text-3xl font-black text-stone-900">Trouver un coiffeur ou une coiffeuse</h1><p class="mt-2 text-sm text-stone-600">Consultez librement les profils, services et prix en FCFA.</p></div>
                <Link :href="route('home')" class="text-sm font-semibold text-stone-600 underline underline-offset-4 hover:text-rose-700">Retour à l’accueil</Link>
            </div>
            <form class="grid gap-4 border-b border-stone-200 bg-white p-5 sm:grid-cols-2 xl:grid-cols-[1.4fr_1fr_1fr_1fr_auto]" @submit.prevent="search">
                <label class="block text-sm font-semibold text-stone-700">Service ou professionnel
                    <input v-model="form.q" type="search" placeholder="Barbier, tresses…" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500" />
                </label>
                <label class="block text-sm font-semibold text-stone-700">Ville / quartier
                    <input v-model="form.ville" type="search" placeholder="Douala, Bonamoussadi…" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500" />
                </label>
                <label class="block text-sm font-semibold text-stone-700">Lieu
                    <select v-model="form.lieu" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500">
                        <option value="">Tous les lieux</option>
                        <option value="salon">En salon</option>
                        <option value="domicile">À domicile</option>
                    </select>
                </label>
                <label class="block text-sm font-semibold text-stone-700">Budget max. (FCFA)
                    <input v-model="form.prix_max" type="number" min="0" step="500" placeholder="Sans limite" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500" />
                </label>
                <button type="submit" class="self-end rounded-lg bg-stone-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-stone-700 disabled:opacity-60" :disabled="form.processing">Rechercher</button>
            </form>

            <p class="mt-7 text-sm text-stone-500">{{ props.prestataires.total }} professionnel(s) trouvé(s)</p>
            <div v-if="props.prestataires.data.length" class="mt-4 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                <div v-for="prestataire in props.prestataires.data" :key="prestataire.id" class="flex flex-col border border-stone-200 bg-white p-5 shadow-sm">
                    <div v-if="prestataire.photo_vitrine" class="mb-4 aspect-[16/9] overflow-hidden bg-stone-100">
                        <img :src="prestataire.photo_vitrine" :alt="`Salon ${prestataire.nom}`" loading="lazy" class="h-full w-full object-cover" />
                    </div>
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-lg font-bold text-stone-900">{{ prestataire.nom }}</p>
                            <p class="text-sm capitalize text-stone-500">{{ prestataire.type_professionnel || 'Professionnel beauté' }} · {{ prestataire.ville }}</p>
                        </div>
                        <span class="text-sm font-medium text-amber-500">★ {{ prestataire.note }}</span>
                    </div>
                    <p class="mt-3 text-sm leading-6 text-stone-600">{{ prestataire.bio }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <span v-for="service in prestataire.services" :key="service.nom" class="rounded-full bg-stone-100 px-2 py-1 text-xs text-stone-600">{{ service.nom }}</span>
                    </div>
                    <div class="mt-5 flex items-center justify-between">
                        <span class="text-sm font-bold text-stone-900">À partir de {{ formatCurrency(Math.min(...prestataire.services.map((service) => service.prix))) }}</span>
                        <Link :href="route('client.prestataire.show', prestataire.id)" class="rounded-lg bg-rose-600 px-3 py-2 text-sm font-semibold text-white hover:bg-rose-700">Voir les services</Link>
                    </div>
                </div>
            </div>
            <div v-else class="mt-4 border border-dashed border-stone-300 bg-white px-6 py-12 text-center">
                <p class="font-semibold text-stone-800">Aucun professionnel ne correspond à ces critères.</p>
                <p class="mt-1 text-sm text-stone-500">Essayez une autre ville, un autre lieu ou un budget différent.</p>
            </div>
            <nav v-if="props.prestataires.links.length > 3" class="mt-8 flex flex-wrap justify-center gap-2" aria-label="Pagination des résultats">
                <button v-for="link in props.prestataires.links" :key="link.label" type="button" :disabled="!link.url" class="min-h-10 border px-3 text-sm" :class="link.active ? 'border-stone-900 bg-stone-900 text-white' : 'border-stone-300 bg-white text-stone-700 disabled:opacity-40'" @click="followPage(link.url)" v-html="link.label"></button>
            </nav>
        </div>
    </PublicLayout>
</template>
