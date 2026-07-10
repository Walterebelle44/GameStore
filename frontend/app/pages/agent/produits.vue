<script setup lang="ts">
definePageMeta({ layout: 'dashboard', middleware: 'agent' })

const api = useApi()
const config = useRuntimeConfig()

const { data: categoriesData } = await useAsyncData('categories-agent', () => api.get('/categories'))
const categories = computed(() => categoriesData.value?.categories ?? [])

const filtres = reactive({ recherche: '', page: 1 })
const produits = ref<any[]>([])
const pagination = ref<any>(null)
const chargement = ref(false)

async function charger() {
  chargement.value = true
  try {
    const res = await api.get('/admin/products', { recherche: filtres.recherche || undefined, page: filtres.page, par_page: 10 })
    produits.value = res.data
    pagination.value = res
  } finally {
    chargement.value = false
  }
}
watch(() => filtres.recherche, () => { filtres.page = 1; charger() })
watch(() => filtres.page, charger)
await charger()

function imageUrl(path: string | null) {
  return path ? `${config.public.storageBase}/${path}` : 'https://placehold.co/100x100/1c1c1c/ff7a1a?text=IMG'
}

// ---- Modal formulaire produit ----
const modalOuverte = ref(false)
const modeEdition = ref(false)
const produitEnCours = ref<any>(null)
const fichierImage = ref<File | null>(null)
const erreurs = ref<Record<string, string[]>>({})
const erreurGenerale = ref('')

const formVide = () => ({
  category_id: '', nom: '', description: '', plateforme: '', editeur: '',
  date_sortie: '', prix: '', prix_promo: '', stock: '', en_vedette: false,
})
const form = reactive(formVide())

function ouvrirCreation() {
  Object.assign(form, formVide())
  fichierImage.value = null
  erreurs.value = {}
  erreurGenerale.value = ''
  modeEdition.value = false
  produitEnCours.value = null
  modalOuverte.value = true
}

function ouvrirEdition(produit: any) {
  Object.assign(form, {
    category_id: produit.category_id, nom: produit.nom, description: produit.description,
    plateforme: produit.plateforme, editeur: produit.editeur, date_sortie: produit.date_sortie?.substring(0, 10),
    prix: produit.prix, prix_promo: produit.prix_promo, stock: produit.stock, en_vedette: produit.en_vedette,
  })
  fichierImage.value = null
  erreurs.value = {}
  erreurGenerale.value = ''
  modeEdition.value = true
  produitEnCours.value = produit
  modalOuverte.value = true
}

function onFichier(e: Event) {
  const target = e.target as HTMLInputElement
  fichierImage.value = target.files?.[0] ?? null
}

async function enregistrer() {
  erreurs.value = {}
  erreurGenerale.value = ''
  const data = new FormData()
  Object.entries(form).forEach(([key, val]) => {
    if (key === 'en_vedette') {
      data.append(key, val ? '1' : '0')
      return
    }
    if (val !== '' && val !== null && val !== undefined) data.append(key, String(val))
  })
  if (fichierImage.value) data.append('image', fichierImage.value)

  try {
    if (modeEdition.value) {
      await api.post(`/admin/products/${produitEnCours.value.id}`, data, true)
    } else {
      await api.post('/admin/products', data, true)
    }
    modalOuverte.value = false
    await charger()
  } catch (e: any) {
    if (e?.data?.errors) {
      erreurs.value = e.data.errors
      erreurGenerale.value = 'Veuillez corriger les champs indiques ci-dessous.'
    } else {
      erreurGenerale.value = e?.data?.message || "Une erreur est survenue lors de l'enregistrement. Verifiez votre connexion au serveur."
    }
    console.error('Erreur enregistrement produit :', e)
  }
}

async function supprimer(produit: any) {
  if (!confirm(`Supprimer definitivement "${produit.nom}" ?`)) return
  await api.del(`/admin/products/${produit.id}`)
  await charger()
}

async function toggleActif(produit: any) {
  await api.patch(`/admin/products/${produit.id}/toggle-active`)
  await charger()
}
</script>

<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-2xl font-black">Gestion du catalogue</h1>
      <button class="btn-primary" @click="ouvrirCreation">+ Ajouter un produit</button>
    </div>

    <input v-model="filtres.recherche" type="text" placeholder="Rechercher un produit..." class="input-field mt-5 max-w-sm" />

    <div class="mt-6 overflow-x-auto card">
      <table class="w-full text-sm">
        <thead class="border-b border-noir-border text-left text-blanc-muted">
          <tr>
            <th class="p-3">Produit</th>
            <th class="p-3">Categorie</th>
            <th class="p-3">Prix</th>
            <th class="p-3">Stock</th>
            <th class="p-3">Statut</th>
            <th class="p-3">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="p in produits" :key="p.id" class="border-b border-noir-border/50">
            <td class="flex items-center gap-3 p-3">
              <img :src="imageUrl(p.image)" class="h-10 w-10 rounded object-cover" />
              <span>{{ p.nom }}</span>
            </td>
            <td class="p-3">{{ p.category?.nom }}</td>
            <td class="p-3">{{ Number(p.prix).toLocaleString('fr-FR') }} FCFA</td>
            <td class="p-3" :class="p.stock <= 0 ? 'text-red-400' : ''">{{ p.stock }}</td>
            <td class="p-3">
              <button class="badge" :class="p.is_active ? 'bg-green-500/10 text-green-400' : 'bg-noir-border text-blanc-muted'" @click="toggleActif(p)">
                {{ p.is_active ? 'Actif' : 'Inactif' }}
              </button>
            </td>
            <td class="space-x-2 p-3">
              <button class="text-orange-400 hover:underline" @click="ouvrirEdition(p)">Modifier</button>
              <button class="text-red-400 hover:underline" @click="supprimer(p)">Supprimer</button>
            </td>
          </tr>
        </tbody>
      </table>
      <p v-if="!chargement && produits.length === 0" class="p-6 text-center text-blanc-muted">Aucun produit.</p>
    </div>

    <div v-if="pagination && pagination.last_page > 1" class="mt-6 flex justify-center gap-2">
      <button v-for="page in pagination.last_page" :key="page" class="h-9 w-9 rounded-lg text-sm"
        :class="filtres.page === page ? 'bg-orange-500 text-noir' : 'border border-noir-border'" @click="filtres.page = page">{{ page }}</button>
    </div>

    <!-- Modal formulaire -->
    <div v-if="modalOuverte" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @click.self="modalOuverte = false">
      <form class="card max-h-[90vh] w-full max-w-xl overflow-y-auto p-6" @submit.prevent="enregistrer">
        <h2 class="text-xl font-bold">{{ modeEdition ? 'Modifier le produit' : 'Ajouter un produit' }}</h2>

        <div v-if="erreurGenerale" class="mt-4 rounded-lg bg-red-500/10 p-3 text-sm text-red-400">{{ erreurGenerale }}</div>

        <div class="mt-4 space-y-4">
          <div>
            <label class="label-field">Nom du produit *</label>
            <input v-model="form.nom" type="text" class="input-field" required />
            <p v-if="erreurs.nom" class="mt-1 text-xs text-red-400">{{ erreurs.nom[0] }}</p>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="label-field">Categorie *</label>
              <select v-model="form.category_id" class="input-field" required>
                <option value="">Choisir...</option>
                <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.nom }}</option>
              </select>
            </div>
            <div>
              <label class="label-field">Plateforme</label>
              <input v-model="form.plateforme" type="text" placeholder="PS5, Xbox, PC..." class="input-field" />
            </div>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="label-field">Editeur</label>
              <input v-model="form.editeur" type="text" class="input-field" />
            </div>
            <div>
              <label class="label-field">Date de sortie</label>
              <input v-model="form.date_sortie" type="date" class="input-field" />
            </div>
          </div>

          <div class="grid grid-cols-3 gap-4">
            <div>
              <label class="label-field">Prix (FCFA) *</label>
              <input v-model="form.prix" type="number" class="input-field" required />
              <p v-if="erreurs.prix" class="mt-1 text-xs text-red-400">{{ erreurs.prix[0] }}</p>
            </div>
            <div>
              <label class="label-field">Prix promo</label>
              <input v-model="form.prix_promo" type="number" class="input-field" />
            </div>
            <div>
              <label class="label-field">Stock *</label>
              <input v-model="form.stock" type="number" class="input-field" required />
            </div>
          </div>

          <div>
            <label class="label-field">Description</label>
            <textarea v-model="form.description" rows="3" class="input-field"></textarea>
          </div>

          <div>
            <label class="label-field">Photo du produit</label>
            <input type="file" accept="image/*" class="input-field" @change="onFichier" />
          </div>

          <label class="flex items-center gap-2 text-sm">
            <input v-model="form.en_vedette" type="checkbox" class="h-4 w-4 accent-orange-500" />
            Mettre en vedette sur la page d'accueil
          </label>
        </div>

        <div class="mt-6 flex gap-3">
          <button type="submit" class="btn-primary flex-1">Enregistrer</button>
          <button type="button" class="btn-secondary flex-1" @click="modalOuverte = false">Annuler</button>
        </div>
      </form>
    </div>
  </div>
</template>