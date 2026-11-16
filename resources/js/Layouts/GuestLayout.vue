<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="min-h-screen bg-[#fbfaf7] text-stone-900">
        <div class="grid min-h-screen lg:grid-cols-[1.02fr_0.98fr]">
            <aside class="relative isolate flex min-h-[340px] overflow-hidden bg-[#241d19] text-white lg:min-h-screen">
                <div
                    class="auth-photo absolute inset-0 bg-cover bg-center"
                    style="background-image: url('https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&amp;fit=crop&amp;w=1800&amp;q=85')"
                ></div>
                <div class="absolute inset-0 bg-gradient-to-t from-[#201916] via-[#201916]/65 to-[#201916]/20"></div>

                <div class="relative z-10 flex w-full flex-col justify-between px-7 py-7 sm:px-10 sm:py-9 lg:px-14 lg:py-12">
                    <Link href="/" class="inline-flex w-fit items-center gap-3 rounded-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-gradient-to-br from-amber-400 via-rose-400 to-fuchsia-500 text-lg font-black text-white shadow-lg shadow-rose-950/30">K</span>
                        <span>
                            <span class="block text-base font-black tracking-[0.12em]">KARIM CUT</span>
                            <span class="mt-0.5 block text-[10px] uppercase tracking-[0.2em] text-stone-300">Barbier · coiffure · beauté</span>
                        </span>
                    </Link>

                    <div class="auth-reveal max-w-xl pb-2 lg:pb-8">
                        <p class="mb-4 text-xs font-semibold uppercase tracking-[0.2em] text-rose-200">L’expérience KARIM CUT</p>
                        <h1 class="max-w-lg text-3xl font-black leading-tight text-white sm:text-4xl lg:text-5xl">
                            Votre style. Vos pros. Votre moment.
                        </h1>
                        <p class="mt-5 max-w-md text-sm leading-6 text-stone-200 sm:text-base sm:leading-7">
                            Découvrez les salons, barbiers et professionnels de beauté, puis réservez votre prochain rendez-vous en toute simplicité.
                        </p>
                        <div class="mt-8 flex items-center gap-3 border-t border-white/20 pt-5 text-xs font-medium text-stone-200 sm:text-sm">
                            <span class="h-2 w-2 rounded-full bg-gradient-to-r from-rose-300 to-amber-300"></span>
                            <span>Le meilleur de la beauté, à portée de rendez-vous</span>
                        </div>
                    </div>

                    <p class="hidden text-xs text-stone-300 lg:block">© {{ new Date().getFullYear() }} KARIM CUT</p>
                </div>
            </aside>

            <main class="flex min-h-[calc(100vh-340px)] items-center justify-center px-6 py-12 sm:px-10 lg:min-h-screen lg:px-14 lg:py-16">
                <div class="w-full max-w-md">
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>

<style>
.auth-photo {
    animation: auth-photo-enter 1s ease-out both;
}

.auth-reveal {
    animation: auth-reveal 650ms 120ms ease-out both;
}

@keyframes auth-photo-enter {
    from { transform: scale(1.04); }
    to { transform: scale(1); }
}

@keyframes auth-reveal {
    from { opacity: 0; transform: translateY(12px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
