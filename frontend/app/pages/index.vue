<script setup lang="ts">
const api = useApi()
const config = useRuntimeConfig()

const { data } = await useAsyncData('produits-vedette', () =>
  api.get('/products', { en_vedette: true, par_page: 8 })
)

const produitsVedette = computed(() => data.value?.data ?? [])

function imageUrl(path: string | null) {
  return path ? `${config.public.storageBase}/${path}` : 'https://placehold.co/400x400/1c1c1c/ff7a1a?text=GameStore'
}
</script>

<template>
  <div>
    <!-- Hero -->
    <section class="relative overflow-hidden border-b border-noir-border bg-gradient-to-br from-noir via-noir-soft to-noir">
      <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 sm:py-28">
        <div class="max-w-2xl">
          <span class="badge bg-orange-500/10 text-orange-400">Livraison partout au Cameroun</span>
          <h1 class="mt-4 text-4xl font-black leading-tight sm:text-5xl">
            Tous vos <span class="text-orange-500">jeux videos</span> et <span class="text-orange-500">consoles</span> a portee de clic
          </h1>
          <p class="mt-4 text-blanc-faible">
            Decouvrez notre catalogue de jeux, consoles et accessoires gaming. Commandez en ligne, payez par Mobile Money et suivez votre commande en temps reel.
          </p>
          <div class="mt-8 flex flex-wrap gap-4">
            <NuxtLink to="/catalogue" class="btn-primary">Voir le catalogue</NuxtLink>
            <NuxtLink to="/suivi" class="btn-secondary">Suivre ma commande</NuxtLink>
          </div>
        </div>
      </div>
    </section>

    <!-- Produits vedette -->
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6">
      <div class="mb-8 flex items-center justify-between">
        <h2 class="text-2xl font-bold">Produits en vedette</h2>
        <NuxtLink to="/catalogue" class="text-sm font-medium text-orange-400 hover:underline">Tout voir &rarr;</NuxtLink>
      </div>

      <div class="grid grid-cols-2 gap-5 sm:grid-cols-3 lg:grid-cols-4">
        <NuxtLink
          v-for="produit in produitsVedette" :key="produit.id"
          :to="`/produit/${produit.slug}`"
          class="card group overflow-hidden transition-transform hover:-translate-y-1 hover:border-orange-500"
        >
          <div class="aspect-square overflow-hidden bg-noir-soft">
            <img :src="imageUrl(produit.image)" :alt="produit.nom" class="h-full w-full object-cover transition-transform group-hover:scale-105" />
          </div>
          <div class="p-4">
            <p class="truncate text-sm font-semibold">{{ produit.nom }}</p>
            <p class="text-xs text-blanc-muted">{{ produit.plateforme }}</p>
            <div class="mt-2 flex items-center gap-2">
              <span class="font-bold text-orange-400">{{ Number(produit.prix_promo || produit.prix).toLocaleString('fr-FR') }} FCFA</span>
              <span v-if="produit.prix_promo" class="text-xs text-blanc-muted line-through">{{ Number(produit.prix).toLocaleString('fr-FR') }}</span>
            </div>
          </div>
        </NuxtLink>
      </div>
    </section>

    <!-- Atouts -->
    <section class="border-t border-noir-border bg-noir-soft">
      <div class="mx-auto grid max-w-7xl gap-8 px-4 py-14 sm:px-6 sm:grid-cols-3">
        <div v-for="atout in [
          { titre: 'Livraison rapide', desc: 'Recevez vos commandes en 24 a 72h partout au Cameroun.' },
          { titre: 'Paiement flexible', desc: 'Orange Money, MTN MoMo, especes ou carte bancaire.' },
          { titre: 'Suivi en temps reel', desc: 'Suivez chaque etape de votre commande jusqu\'a la livraison.' },
        ]" :key="atout.titre" class="text-center sm:text-left">
          <div class="mx-auto mb-3 flex h-10 w-10 items-center justify-center rounded-lg bg-orange-500/10 text-orange-400 sm:mx-0">&#9733;</div>
          <h3 class="font-semibold">{{ atout.titre }}</h3>
          <p class="mt-1 text-sm text-blanc-muted">{{ atout.desc }}</p>
        </div>
      </div>
    </section>
  </div>
</template>
