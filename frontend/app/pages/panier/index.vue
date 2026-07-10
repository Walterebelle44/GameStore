<script setup lang="ts">
const cart = useCartStore()
const config = useRuntimeConfig()

function imageUrl(path: string | null) {
  return path ? `${config.public.storageBase}/${path}` : 'https://placehold.co/200x200/1c1c1c/ff7a1a?text=GameStore'
}
</script>

<template>
  <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
    <h1 class="text-3xl font-black">Mon panier</h1>

    <div v-if="cart.items.length === 0" class="mt-10 rounded-xl border border-noir-border py-20 text-center text-blanc-muted">
      Votre panier est vide.
      <div class="mt-4"><NuxtLink to="/catalogue" class="btn-primary inline-flex">Parcourir le catalogue</NuxtLink></div>
    </div>

    <div v-else class="mt-8 grid gap-8 lg:grid-cols-[1fr_340px]">
      <div class="space-y-4">
        <div v-for="item in cart.items" :key="item.product_id" class="card flex gap-4 p-4">
          <img :src="imageUrl(item.image)" :alt="item.nom" class="h-20 w-20 rounded-lg object-cover" />
          <div class="flex-1">
            <p class="font-semibold">{{ item.nom }}</p>
            <p class="text-sm text-orange-400">{{ item.prix.toLocaleString('fr-FR') }} FCFA</p>
            <div class="mt-2 flex items-center gap-3">
              <div class="flex items-center rounded-lg border border-noir-border">
                <button class="px-2.5 py-1" @click="cart.modifierQuantite(item.product_id, item.quantite - 1)">-</button>
                <span class="w-8 text-center text-sm">{{ item.quantite }}</span>
                <button class="px-2.5 py-1" @click="cart.modifierQuantite(item.product_id, item.quantite + 1)">+</button>
              </div>
              <button class="text-sm text-red-400 hover:underline" @click="cart.retirer(item.product_id)">Retirer</button>
            </div>
          </div>
          <div class="font-semibold">{{ (item.prix * item.quantite).toLocaleString('fr-FR') }} FCFA</div>
        </div>
      </div>

      <aside class="card h-fit space-y-3 p-5">
        <h2 class="font-semibold">Recapitulatif</h2>
        <div class="flex justify-between text-sm text-blanc-faible">
          <span>Sous-total</span><span>{{ cart.sousTotal.toLocaleString('fr-FR') }} FCFA</span>
        </div>
        <div class="flex justify-between text-sm text-blanc-faible">
          <span>Livraison</span><span>{{ cart.fraisLivraison === 0 ? 'Gratuite' : cart.fraisLivraison.toLocaleString('fr-FR') + ' FCFA' }}</span>
        </div>
        <div class="border-t border-noir-border pt-3 flex justify-between font-bold">
          <span>Total</span><span class="text-orange-400">{{ cart.total.toLocaleString('fr-FR') }} FCFA</span>
        </div>
        <NuxtLink to="/commande/valider" class="btn-primary mt-2 w-full">Passer la commande</NuxtLink>
      </aside>
    </div>
  </div>
</template>
