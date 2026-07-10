<script setup lang="ts">
definePageMeta({ layout: 'dashboard', middleware: 'agent' })

const api = useApi()

const filtres = reactive({ statut: '', recherche: '', page: 1 })
const commandes = ref<any[]>([])
const pagination = ref<any>(null)
const chargement = ref(false)
const commandeSelectionnee = ref<any>(null)

const statuts = ['en_attente', 'confirmee', 'en_preparation', 'expediee', 'livree', 'annulee']
const labels: Record<string, string> = {
  en_attente: 'En attente', confirmee: 'Confirmee', en_preparation: 'En preparation',
  expediee: 'Expediee', livree: 'Livree', annulee: 'Annulee',
}
const couleurs: Record<string, string> = {
  en_attente: 'bg-yellow-500/10 text-yellow-400', confirmee: 'bg-blue-500/10 text-blue-400',
  en_preparation: 'bg-purple-500/10 text-purple-400', expediee: 'bg-orange-500/10 text-orange-400',
  livree: 'bg-green-500/10 text-green-400', annulee: 'bg-red-500/10 text-red-400',
}

async function charger() {
  chargement.value = true
  try {
    const res = await api.get('/admin/orders', {
      statut: filtres.statut || undefined,
      recherche: filtres.recherche || undefined,
      page: filtres.page,
      par_page: 12,
    })
    commandes.value = res.data
    pagination.value = res
  } finally {
    chargement.value = false
  }
}

watch(() => [filtres.statut, filtres.recherche], () => { filtres.page = 1; charger() })
watch(() => filtres.page, charger)
await charger()

async function voirDetail(cmd: any) {
  const res = await api.get(`/admin/orders/${cmd.id}`)
  commandeSelectionnee.value = res.order
}

async function changerStatut(statut: string) {
  if (!commandeSelectionnee.value) return
  await api.patch(`/admin/orders/${commandeSelectionnee.value.id}/statut`, { statut })
  await voirDetail(commandeSelectionnee.value)
  await charger()
}

async function changerPaiement(statut_paiement: string) {
  if (!commandeSelectionnee.value) return
  await api.patch(`/admin/orders/${commandeSelectionnee.value.id}/paiement`, { statut_paiement })
  await voirDetail(commandeSelectionnee.value)
}
</script>

<template>
  <div>
    <h1 class="text-2xl font-black">Gestion des commandes</h1>

    <div class="mt-5 flex flex-wrap gap-3">
      <input v-model="filtres.recherche" type="text" placeholder="Rechercher (nom, email, numero...)" class="input-field max-w-xs" />
      <select v-model="filtres.statut" class="input-field w-auto">
        <option value="">Tous les statuts</option>
        <option v-for="s in statuts" :key="s" :value="s">{{ labels[s] }}</option>
      </select>
    </div>

    <div class="mt-6 overflow-x-auto card">
      <table class="w-full text-sm">
        <thead class="border-b border-noir-border text-left text-blanc-muted">
          <tr>
            <th class="p-3">Numero</th>
            <th class="p-3">Client</th>
            <th class="p-3">Date</th>
            <th class="p-3">Total</th>
            <th class="p-3">Statut</th>
            <th class="p-3">Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="cmd in commandes" :key="cmd.id" class="border-b border-noir-border/50">
            <td class="p-3 font-medium">{{ cmd.numero_commande }}</td>
            <td class="p-3">{{ cmd.client_prenom }} {{ cmd.client_nom }}<br /><span class="text-xs text-blanc-muted">{{ cmd.client_telephone }}</span></td>
            <td class="p-3">{{ new Date(cmd.created_at).toLocaleDateString('fr-FR') }}</td>
            <td class="p-3 font-semibold text-orange-400">{{ Number(cmd.total).toLocaleString('fr-FR') }}</td>
            <td class="p-3"><span class="badge" :class="couleurs[cmd.statut]">{{ labels[cmd.statut] }}</span></td>
            <td class="p-3"><button class="text-orange-400 hover:underline" @click="voirDetail(cmd)">Gerer</button></td>
          </tr>
        </tbody>
      </table>
      <p v-if="!chargement && commandes.length === 0" class="p-6 text-center text-blanc-muted">Aucune commande trouvee.</p>
    </div>

    <div v-if="pagination && pagination.last_page > 1" class="mt-6 flex justify-center gap-2">
      <button v-for="page in pagination.last_page" :key="page" class="h-9 w-9 rounded-lg text-sm"
        :class="filtres.page === page ? 'bg-orange-500 text-noir' : 'border border-noir-border'" @click="filtres.page = page">{{ page }}</button>
    </div>

    <!-- Modal detail -->
    <div v-if="commandeSelectionnee" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @click.self="commandeSelectionnee = null">
      <div class="card max-h-[90vh] w-full max-w-2xl overflow-y-auto p-6">
        <div class="flex items-center justify-between">
          <h2 class="text-xl font-bold">Commande {{ commandeSelectionnee.numero_commande }}</h2>
          <button class="text-blanc-muted hover:text-white" @click="commandeSelectionnee = null">&times;</button>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-4 text-sm">
          <div><p class="text-blanc-muted">Client</p><p>{{ commandeSelectionnee.client_prenom }} {{ commandeSelectionnee.client_nom }}</p></div>
          <div><p class="text-blanc-muted">Telephone</p><p>{{ commandeSelectionnee.client_telephone }}</p></div>
          <div><p class="text-blanc-muted">Email</p><p>{{ commandeSelectionnee.client_email }}</p></div>
          <div><p class="text-blanc-muted">Adresse</p><p>{{ commandeSelectionnee.client_adresse }}, {{ commandeSelectionnee.client_ville }}</p></div>
        </div>

        <div class="mt-4">
          <p class="mb-2 font-semibold">Articles</p>
          <div v-for="item in commandeSelectionnee.items" :key="item.id" class="flex justify-between border-b border-noir-border/50 py-1 text-sm">
            <span>{{ item.nom_produit }} x{{ item.quantite }}</span>
            <span>{{ Number(item.sous_total).toLocaleString('fr-FR') }} FCFA</span>
          </div>
        </div>

        <div class="mt-4">
          <label class="label-field">Statut de la commande</label>
          <select :value="commandeSelectionnee.statut" class="input-field" @change="changerStatut(($event.target as HTMLSelectElement).value)">
            <option v-for="s in statuts" :key="s" :value="s">{{ labels[s] }}</option>
          </select>
        </div>

        <div class="mt-4">
          <label class="label-field">Statut de paiement</label>
          <select :value="commandeSelectionnee.statut_paiement" class="input-field" @change="changerPaiement(($event.target as HTMLSelectElement).value)">
            <option value="en_attente">En attente</option>
            <option value="paye">Paye</option>
            <option value="echoue">Echoue</option>
            <option value="rembourse">Rembourse</option>
          </select>
        </div>

        <div v-if="commandeSelectionnee.status_histories?.length" class="mt-4">
          <p class="mb-2 font-semibold">Historique</p>
          <div v-for="h in commandeSelectionnee.status_histories" :key="h.id" class="text-xs text-blanc-muted">
            {{ new Date(h.created_at).toLocaleString('fr-FR') }} - {{ labels[h.statut] || h.statut }}
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
