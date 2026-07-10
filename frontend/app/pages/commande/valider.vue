<script setup lang="ts">
const cart = useCartStore()
const auth = useAuthStore()
const api = useApi()
const router = useRouter()

if (cart.items.length === 0) {
  await navigateTo('/panier')
}

const form = reactive({
  client_nom: auth.user?.nom || '',
  client_prenom: auth.user?.prenom || '',
  client_email: auth.user?.email || '',
  client_telephone: auth.user?.telephone || '',
  client_adresse: auth.user?.adresse || '',
  client_ville: auth.user?.ville || '',
  client_quartier: '',
  client_note: '',
  moyen_paiement: 'orange_money',
})

const moyensPaiement = [
  { value: 'orange_money', label: 'Orange Money' },
  { value: 'mtn_momo', label: 'MTN Mobile Money' },
  { value: 'especes', label: 'Especes a la livraison' },
  { value: 'carte_bancaire', label: 'Carte bancaire' },
]

const enCours = ref(false)
const erreurs = ref<Record<string, string[]>>({})
const erreurGenerale = ref('')

async function soumettre() {
  enCours.value = true
  erreurs.value = {}
  erreurGenerale.value = ''

  try {
    const res = await api.post('/orders', {
      ...form,
      articles: cart.items.map((i) => ({ product_id: i.product_id, quantite: i.quantite })),
    })

    cart.vider()
    await router.push(`/commande/confirmation/${res.order.numero_commande}`)
  } catch (e: any) {
    if (e?.data?.errors) {
      erreurs.value = e.data.errors
    } else {
      erreurGenerale.value = e?.data?.message || 'Une erreur est survenue. Veuillez reessayer.'
    }
  } finally {
    enCours.value = false
  }
}
</script>

<template>
  <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
    <h1 class="text-3xl font-black">Finaliser la commande</h1>
    <p class="mt-1 text-blanc-muted">Remplissez vos informations pour recevoir votre commande.</p>

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_320px]">
      <form class="card space-y-5 p-6" @submit.prevent="soumettre">
        <div v-if="erreurGenerale" class="rounded-lg bg-red-500/10 p-3 text-sm text-red-400">{{ erreurGenerale }}</div>

        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="label-field">Nom *</label>
            <input v-model="form.client_nom" type="text" class="input-field" required />
            <p v-if="erreurs.client_nom" class="mt-1 text-xs text-red-400">{{ erreurs.client_nom[0] }}</p>
          </div>
          <div>
            <label class="label-field">Prenom *</label>
            <input v-model="form.client_prenom" type="text" class="input-field" required />
            <p v-if="erreurs.client_prenom" class="mt-1 text-xs text-red-400">{{ erreurs.client_prenom[0] }}</p>
          </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="label-field">Email *</label>
            <input v-model="form.client_email" type="email" class="input-field" required />
            <p v-if="erreurs.client_email" class="mt-1 text-xs text-red-400">{{ erreurs.client_email[0] }}</p>
          </div>
          <div>
            <label class="label-field">Telephone *</label>
            <input v-model="form.client_telephone" type="tel" class="input-field" placeholder="+237 6XX XXX XXX" required />
            <p v-if="erreurs.client_telephone" class="mt-1 text-xs text-red-400">{{ erreurs.client_telephone[0] }}</p>
          </div>
        </div>

        <div>
          <label class="label-field">Adresse complete *</label>
          <input v-model="form.client_adresse" type="text" class="input-field" required />
          <p v-if="erreurs.client_adresse" class="mt-1 text-xs text-red-400">{{ erreurs.client_adresse[0] }}</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="label-field">Ville *</label>
            <input v-model="form.client_ville" type="text" placeholder="Douala, Yaounde..." class="input-field" required />
            <p v-if="erreurs.client_ville" class="mt-1 text-xs text-red-400">{{ erreurs.client_ville[0] }}</p>
          </div>
          <div>
            <label class="label-field">Quartier</label>
            <input v-model="form.client_quartier" type="text" class="input-field" />
          </div>
        </div>

        <div>
          <label class="label-field">Moyen de paiement *</label>
          <div class="grid grid-cols-2 gap-3">
            <label
              v-for="moyen in moyensPaiement" :key="moyen.value"
              class="cursor-pointer rounded-lg border px-4 py-3 text-sm transition-colors"
              :class="form.moyen_paiement === moyen.value ? 'border-orange-500 bg-orange-500/10 text-orange-400' : 'border-noir-border text-blanc-faible'"
            >
              <input v-model="form.moyen_paiement" type="radio" :value="moyen.value" class="hidden" />
              {{ moyen.label }}
            </label>
          </div>
        </div>

        <div>
          <label class="label-field">Note pour la livraison (optionnel)</label>
          <textarea v-model="form.client_note" rows="3" class="input-field"></textarea>
        </div>

        <button type="submit" :disabled="enCours" class="btn-primary w-full">
          {{ enCours ? 'Traitement en cours...' : 'Confirmer la commande' }}
        </button>
      </form>

      <aside class="card h-fit space-y-3 p-5">
        <h2 class="font-semibold">Recapitulatif</h2>
        <div v-for="item in cart.items" :key="item.product_id" class="flex justify-between text-sm text-blanc-faible">
          <span>{{ item.nom }} x{{ item.quantite }}</span>
          <span>{{ (item.prix * item.quantite).toLocaleString('fr-FR') }} FCFA</span>
        </div>
        <div class="border-t border-noir-border pt-3 flex justify-between text-sm text-blanc-faible">
          <span>Livraison</span><span>{{ cart.fraisLivraison === 0 ? 'Gratuite' : cart.fraisLivraison.toLocaleString('fr-FR') + ' FCFA' }}</span>
        </div>
        <div class="flex justify-between font-bold">
          <span>Total</span><span class="text-orange-400">{{ cart.total.toLocaleString('fr-FR') }} FCFA</span>
        </div>
      </aside>
    </div>
  </div>
</template>
