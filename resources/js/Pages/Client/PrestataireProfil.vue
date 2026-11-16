<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { formatCurrency } from '@/utils/currency';

const props = defineProps({
    prestataire: Object,
});

const page = usePage();
const isClient = page.props.auth?.user?.role === 'client';
</script>

<template>
    <Head :title="props.prestataire.nom" />

    <PublicLayout>
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <Link :href="route('client.recherche')" class="mb-7 inline-flex text-sm font-semibold text-stone-600 underline underline-offset-4 hover:text-rose-700">← Retour aux professionnels</Link>
            <div v-if="props.prestataire.photo_vitrine" class="mb-8 aspect-[2/1] max-h-[480px] overflow-hidden bg-stone-100">
                <img :src="props.prestataire.photo_vitrine" :alt="`Salon ${props.prestataire.nom}`" class="h-full w-full object-cover" />
            </div>
            <section class="grid overflow-hidden border border-stone-200 bg-white lg:grid-cols-[1fr_0.82fr]">
                <div class="flex flex-col justify-center bg-gradient-to-br from-rose-50 via-white to-amber-50 p-7 sm:p-10 lg:p-14">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-rose-700">Profil professionnel vérifié</p>
                    <h1 class="mt-4 text-3xl font-black text-stone-900 sm:text-4xl">{{ props.prestataire.nom }}</h1>
                    <p class="mt-3 text-sm font-semibold capitalize text-stone-600">{{ props.prestataire.type_professionnel || 'Coiffure & beauté' }}</p>
                    <p class="mt-5 max-w-xl leading-7 text-stone-600">{{ props.prestataire.bio }}</p>
                    <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-stone-600">
                        <span>📍 {{ props.prestataire.ville }}</span>
                        <span>★ {{ props.prestataire.note }}</span>
                        <span v-if="props.prestataire.accepte_domicile" class="text-emerald-800">Rendez-vous à domicile disponibles</span>
                    </div>
                    <p v-if="props.prestataire.quartier || props.prestataire.adresse_salon" class="mt-3 text-sm leading-6 text-stone-600"><span v-if="props.prestataire.quartier">{{ props.prestataire.quartier }}<span v-if="props.prestataire.adresse_salon"> · </span></span>{{ props.prestataire.adresse_salon }}</p>
                    <a v-if="props.prestataire.telephone_salon" :href="`tel:${props.prestataire.telephone_salon}`" class="mt-2 w-fit text-sm font-semibold text-rose-800 underline decoration-rose-300 underline-offset-4">{{ props.prestataire.telephone_salon }}</a>
                    <div class="mt-8">
                        <Link v-if="isClient" :href="route('client.prestataire.reserver', props.prestataire.id)" class="inline-flex min-h-12 items-center justify-center rounded-lg bg-gradient-to-r from-rose-600 to-amber-500 px-5 py-3 text-sm font-bold text-white hover:brightness-105">Choisir une prestation et réserver</Link>
                        <Link v-else :href="route('login')" class="inline-flex min-h-12 items-center justify-center rounded-lg bg-stone-900 px-5 py-3 text-sm font-bold text-white hover:bg-stone-700">Connectez-vous pour réserver</Link>
                    </div>
                </div>

                <div class="p-6 sm:p-8 lg:p-10">
                    <div class="flex items-end justify-between gap-4 border-b border-stone-200 pb-4"><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-stone-500">Catalogue</p><h2 class="mt-1 text-xl font-bold text-stone-900">Prestations proposées</h2></div><span class="text-xs text-stone-500">{{ props.prestataire.services.length }} service(s)</span></div>
                    <div v-if="props.prestataire.services.length" class="divide-y divide-stone-200">
                        <article v-for="service in props.prestataire.services" :key="service.id" class="py-5">
                            <div class="flex items-start justify-between gap-4"><div><h3 class="font-semibold text-stone-900">{{ service.nom }}</h3><p class="mt-1 text-sm text-stone-500">{{ service.duree }}</p></div><span class="shrink-0 text-right font-bold text-stone-900">{{ formatCurrency(service.prix) }}</span></div>
                            <p v-if="service.description" class="mt-2 text-sm leading-6 text-stone-600">{{ service.description }}</p>
                            <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-rose-800">{{ service.type === 'domicile' ? 'À domicile' : 'Au salon' }}</p>
                        </article>
                    </div>
                    <p v-else class="py-10 text-sm text-stone-500">Aucune prestation n’est encore publiée.</p>
                </div>
            </section>

            <section v-if="props.prestataire.photos.length" class="mt-10">
                <div class="mb-5 border-b border-stone-200 pb-4"><p class="text-xs font-bold uppercase tracking-[0.16em] text-rose-700">En images</p><h2 class="mt-1 text-xl font-bold text-stone-900">Le salon</h2></div>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    <figure v-for="(photo, index) in props.prestataire.photos" :key="photo" class="aspect-square overflow-hidden bg-stone-100">
                        <img :src="photo" :alt="`Photo ${index + 1} du salon ${props.prestataire.nom}`" loading="lazy" class="h-full w-full object-cover transition duration-300 hover:scale-[1.02]" />
                    </figure>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>
