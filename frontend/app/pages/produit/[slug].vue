<script setup lang="ts">
const route = useRoute()
const api = useApi()
const config = useRuntimeConfig()
const cart = useCartStore()

const { data, error } = await useAsyncData(`produit-${route.params.slug}`, () =>
  api.get(`/products/${route.params.slug}`)
)

if (error.value) {
  throw createError({ statusCode: 404, statusMessage: 'Produit introuvable' })
}

const produit = computed(() => data.value?.product)
const quantite = ref(1)
const messageAjout = ref('')

function imageUrl(path: string | null) {
  return path ? `${config.public.storageBase}/${path}` : 'https://placehold.co/600x600/1c1c1c/ff7a1a?text=GameStore'
}

function ajouterAuPanier() {
  if (!produit.value) return
  cart.ajouter({
    product_id: produit.value.id,
    nom: produit.value.nom,
    image: produit.value.image,
    prix: Number(produit.value.prix_promo || produit.value.prix),
    stock: produit.value.stock,
  }, quantite.value)
  messageAjout.value = 'Produit ajoute au panier !'
  setTimeout(() => (messageAjout.value = ''), 2500)
}
</script>

<template>
  <div v-if="produit" class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
    <div class="grid gap-10 lg:grid-cols-2">
      <div class="card overflow-hidden">
        <img :src="imageUrl(produit.image)" :alt="produit.nom" class="aspect-square w-full object-cover" />
      </div>

      <div>
        <p class="text-sm text-orange-400">{{ produit.category?.nom }} &middot; {{ produit.plateforme }}</p>
        <h1 class="mt-1 text-3xl font-black">{{ produit.nom }}</h1>
        <p class="mt-2 text-sm text-blanc-muted">Editeur : {{ produit.editeur || 'N/A' }}</p>

        <div class="mt-5 flex items-baseline gap-3">
          <span class="text-3xl font-bold text-orange-400">{{ Number(produit.prix_promo || produit.prix).toLocaleString('fr-FR') }} FCFA</span>
          <span v-if="produit.prix_promo" class="text-lg text-blanc-muted line-through">{{ Number(produit.prix).toLocaleString('fr-FR') }} FCFA</span>
        </div>

        <p class="mt-2 text-sm" :class="produit.stock > 0 ? 'text-green-400' : 'text-red-400'">
          {{ produit.stock > 0 ? `${produit.stock} unite(s) en stock` : 'Rupture de stock' }}
        </p>

        <p class="mt-6 leading-relaxed text-blanc-faible">{{ produit.description }}</p>

        <div class="mt-8 flex items-center gap-4">
          <div class="flex items-center rounded-lg border border-noir-border">
            <button class="px-3 py-2 text-lg" @click="quantite = Math.max(1, quantite - 1)">-</button>
            <span class="w-10 text-center">{{ quantite }}</span>
            <button class="px-3 py-2 text-lg" @click="quantite = Math.min(produit.stock, quantite + 1)">+</button>
          </div>
          <button :disabled="produit.stock <= 0" class="btn-primary flex-1" @click="ajouterAuPanier">
            Ajouter au panier
          </button>
        </div>
        <p v-if="messageAjout" class="mt-3 text-sm text-green-400">{{ messageAjout }}</p>

        <NuxtLink to="/panier" class="mt-4 inline-block text-sm text-orange-400 hover:underline">Voir mon panier &rarr;</NuxtLink>
      </div>
    </div>
  </div>
</template>
