<script setup lang="ts">
const api = useApi()
const config = useRuntimeConfig()
const cart = useCartStore()
const route = useRoute()
const router = useRouter()

const filtres = reactive({
  recherche: (route.query.recherche as string) || '',
  categorie_id: (route.query.categorie_id as string) || '',
  plateforme: (route.query.plateforme as string) || '',
  prix_min: '',
  prix_max: '',
  en_stock: false,
  tri: 'recent',
  page: 1,
})

const { data: categoriesData } = await useAsyncData('categories', () => api.get('/categories'))
const categories = computed(() => categoriesData.value?.categories ?? [])

const { data: plateformesData } = await useAsyncData('plateformes', () => api.get('/products/plateformes'))
const plateformes = computed(() => plateformesData.value?.plateformes ?? [])

const produits = ref<any[]>([])
const pagination = ref<any>(null)
const chargement = ref(false)

async function charger() {
  chargement.value = true
  try {
    const res = await api.get('/products', {
      recherche: filtres.recherche || undefined,
      categorie_id: filtres.categorie_id || undefined,
      plateforme: filtres.plateforme || undefined,
      prix_min: filtres.prix_min || undefined,
      prix_max: filtres.prix_max || undefined,
      en_stock: filtres.en_stock || undefined,
      tri: filtres.tri,
      page: filtres.page,
      par_page: 12,
    })
    produits.value = res.data
    pagination.value = res
  } finally {
    chargement.value = false
  }
}

watch(() => [filtres.recherche, filtres.categorie_id, filtres.plateforme, filtres.prix_min, filtres.prix_max, filtres.en_stock, filtres.tri], () => {
  filtres.page = 1
  charger()
}, { deep: true })

watch(() => filtres.page, charger)

await charger()

function imageUrl(path: string | null) {
  return path ? `${config.public.storageBase}/${path}` : 'https://placehold.co/400x400/1c1c1c/ff7a1a?text=GameStore'
}

function ajouterAuPanier(produit: any) {
  cart.ajouter({
    product_id: produit.id,
    nom: produit.nom,
    image: produit.image,
    prix: Number(produit.prix_promo || produit.prix),
    stock: produit.stock,
  })
}
</script>

<template>
  <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
    <h1 class="text-3xl font-black">Catalogue</h1>
    <p class="mt-1 text-blanc-muted">Explorez notre selection de jeux, consoles et accessoires.</p>

    <div class="mt-8 grid gap-8 lg:grid-cols-[260px_1fr]">
      <!-- Filtres -->
      <aside class="card h-fit space-y-5 p-5">
        <div>
          <label class="label-field">Recherche</label>
          <input v-model="filtres.recherche" type="text" placeholder="Nom du jeu, console..." class="input-field" />
        </div>
        <div>
          <label class="label-field">Categorie</label>
          <select v-model="filtres.categorie_id" class="input-field">
            <option value="">Toutes</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.nom }}</option>
          </select>
        </div>
        <div>
          <label class="label-field">Plateforme</label>
          <select v-model="filtres.plateforme" class="input-field">
            <option value="">Toutes</option>
            <option v-for="p in plateformes" :key="p" :value="p">{{ p }}</option>
          </select>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="label-field">Prix min</label>
            <input v-model="filtres.prix_min" type="number" class="input-field" placeholder="0" />
          </div>
          <div>
            <label class="label-field">Prix max</label>
            <input v-model="filtres.prix_max" type="number" class="input-field" placeholder="500000" />
          </div>
        </div>
        <label class="flex items-center gap-2 text-sm text-blanc-faible">
          <input v-model="filtres.en_stock" type="checkbox" class="h-4 w-4 accent-orange-500" />
          En stock uniquement
        </label>
      </aside>

      <!-- Resultats -->
      <div>
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
          <p class="text-sm text-blanc-muted">{{ pagination?.total ?? 0 }} produit(s) trouve(s)</p>
          <select v-model="filtres.tri" class="input-field w-auto">
            <option value="recent">Plus recent</option>
            <option value="prix_asc">Prix croissant</option>
            <option value="prix_desc">Prix decroissant</option>
            <option value="nom_asc">Nom A-Z</option>
            <option value="populaire">Popularite</option>
          </select>
        </div>

        <div v-if="chargement" class="py-20 text-center text-blanc-muted">Chargement du catalogue...</div>

        <div v-else-if="produits.length === 0" class="py-20 text-center text-blanc-muted">
          Aucun produit ne correspond a ces criteres.
        </div>

        <div v-else class="grid grid-cols-2 gap-5 sm:grid-cols-3 xl:grid-cols-4">
          <div v-for="produit in produits" :key="produit.id" class="card group overflow-hidden">
            <NuxtLink :to="`/produit/${produit.slug}`" class="block aspect-square overflow-hidden bg-noir-soft">
              <img :src="imageUrl(produit.image)" :alt="produit.nom" class="h-full w-full object-cover transition-transform group-hover:scale-105" />
            </NuxtLink>
            <div class="p-4">
              <p class="text-xs text-blanc-muted">{{ produit.category?.nom }}</p>
              <NuxtLink :to="`/produit/${produit.slug}`" class="line-clamp-1 font-semibold hover:text-orange-400">{{ produit.nom }}</NuxtLink>
              <div class="mt-1 flex items-center gap-2">
                <span class="font-bold text-orange-400">{{ Number(produit.prix_promo || produit.prix).toLocaleString('fr-FR') }} FCFA</span>
                <span v-if="produit.prix_promo" class="text-xs text-blanc-muted line-through">{{ Number(produit.prix).toLocaleString('fr-FR') }}</span>
              </div>
              <p class="mt-1 text-xs" :class="produit.stock > 0 ? 'text-green-400' : 'text-red-400'">
                {{ produit.stock > 0 ? `${produit.stock} en stock` : 'Rupture de stock' }}
              </p>
              <button :disabled="produit.stock <= 0" class="btn-primary mt-3 w-full !py-2 text-sm" @click="ajouterAuPanier(produit)">
                Ajouter au panier
              </button>
            </div>
          </div>
        </div>

        <!-- Pagination -->
        <div v-if="pagination && pagination.last_page > 1" class="mt-8 flex items-center justify-center gap-2">
          <button
            v-for="page in pagination.last_page" :key="page"
            class="h-9 w-9 rounded-lg text-sm font-medium"
            :class="filtres.page === page ? 'bg-orange-500 text-noir' : 'border border-noir-border text-blanc-faible hover:border-orange-500'"
            @click="filtres.page = page"
          >
            {{ page }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
