<script setup lang="ts">
import { storeToRefs } from 'pinia'

const auth = useAuthStore()
const cart = useCartStore()
const { nombreArticles } = storeToRefs(cart)
const menuOuvert = ref(false)
</script>

<template>
  <div class="min-h-screen bg-noir text-blanc-fort flex flex-col">
    <header class="sticky top-0 z-40 border-b border-noir-border bg-noir/95 backdrop-blur">
      <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6">
        <NuxtLink to="/" class="flex items-center gap-2 text-xl font-black tracking-tight">
          <span class="text-orange-500">Game</span><span class="text-blanc-fort">Store</span>
          <span class="hidden text-xs font-normal text-blanc-muted sm:inline">Cameroun</span>
        </NuxtLink>

        <nav class="hidden items-center gap-6 text-sm font-medium md:flex">
          <NuxtLink to="/catalogue" class="hover:text-orange-400">Catalogue</NuxtLink>
          <NuxtLink to="/suivi" class="hover:text-orange-400">Suivi de commande</NuxtLink>
          <NuxtLink v-if="auth.isAdmin" to="/admin" class="hover:text-orange-400">Administration</NuxtLink>
        </nav>

        <div class="flex items-center gap-3">
          <NuxtLink to="/panier" class="relative rounded-lg border border-noir-border p-2 hover:border-orange-500">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 1.94-4.685 2.438-7.152.078-.383-.22-.738-.611-.738H5.106M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
            </svg>
            <span v-if="nombreArticles > 0" class="absolute -right-1.5 -top-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-orange-500 text-[11px] font-bold text-noir">
              {{ nombreArticles }}
            </span>
          </NuxtLink>

          <template v-if="auth.isAuthenticated">
            <NuxtLink to="/compte" class="btn-secondary !px-3 !py-2 text-sm">{{ auth.user?.prenom }}</NuxtLink>
          </template>
          <template v-else>
            <NuxtLink to="/connexion" class="btn-primary !px-4 !py-2 text-sm">Connexion</NuxtLink>
          </template>

          <button class="md:hidden" @click="menuOuvert = !menuOuvert">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
            </svg>
          </button>
        </div>
      </div>

      <div v-if="menuOuvert" class="border-t border-noir-border px-4 py-3 md:hidden">
        <nav class="flex flex-col gap-3 text-sm font-medium">
          <NuxtLink to="/catalogue" @click="menuOuvert = false">Catalogue</NuxtLink>
          <NuxtLink to="/suivi" @click="menuOuvert = false">Suivi de commande</NuxtLink>
          <NuxtLink v-if="auth.isAgent || auth.isAdmin" to="/agent" @click="menuOuvert = false">Espace Agent</NuxtLink>
          <NuxtLink v-if="auth.isAdmin" to="/admin" @click="menuOuvert = false">Administration</NuxtLink>
        </nav>
      </div>
    </header>

    <main class="flex-1">
      <slot />
    </main>

    <footer class="border-t border-noir-border bg-noir-soft">
      <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
        <div class="grid gap-8 sm:grid-cols-3">
          <div>
            <div class="text-lg font-black"><span class="text-orange-500">Game</span>Store</div>
            <p class="mt-2 text-sm text-blanc-muted">
              Votre boutique en ligne de jeux videos et consoles au Cameroun. Livraison rapide, paiement Mobile Money et especes.
            </p>
          </div>
          <div>
            <h4 class="mb-2 font-semibold text-blanc-faible">Liens utiles</h4>
            <ul class="space-y-1 text-sm text-blanc-muted">
              <li><NuxtLink to="/catalogue" class="hover:text-orange-400">Catalogue</NuxtLink></li>
              <li><NuxtLink to="/suivi" class="hover:text-orange-400">Suivi de commande</NuxtLink></li>
              <li><NuxtLink to="/connexion" class="hover:text-orange-400">Mon compte</NuxtLink></li>
            </ul>
          </div>
          <div>
            <h4 class="mb-2 font-semibold text-blanc-faible">Contact</h4>
            <p class="text-sm text-blanc-muted">Douala, Cameroun<br />+237 6XX XXX XXX<br />contact@gamestore.cm</p>
          </div>
        </div>
        <p class="mt-8 text-center text-xs text-blanc-muted">&copy; {{ new Date().getFullYear() }} GameStore Cameroun. Tous droits reserves.</p>
      </div>
    </footer>
  </div>
</template>
