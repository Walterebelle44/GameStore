<script setup lang="ts">
definePageMeta({ layout: 'dashboard', middleware: 'agent' })

const api = useApi()
const onglet = ref<'compte' | 'invites'>('compte')
const recherche = ref('')
const page = ref(1)

const clientsData = ref<any>(null)
const invitesData = ref<any>(null)
const chargement = ref(false)

const historique = ref<any>(null)
const historiqueOuvert = ref(false)

async function charger() {
  chargement.value = true
  try {
    if (onglet.value === 'compte') {
      clientsData.value = await api.get('/admin/clients', { recherche: recherche.value || undefined, page: page.value, par_page: 10 })
    } else {
      invitesData.value = await api.get('/admin/clients/invites', { recherche: recherche.value || undefined, page: page.value, par_page: 10 })
    }
  } finally {
    chargement.value = false
  }
}
watch([onglet, recherche], () => { page.value = 1; charger() })
watch(page, charger)
await charger()

async function voirHistorique(client: any) {
  historique.value = await api.get(`/admin/clients/${client.id}/historique`)
  historiqueOuvert.value = true
}

async function voirHistoriqueInvite(client: any) {
  historique.value = await api.get('/admin/clients/historique-invite', { email: client.client_email })
  historique.value.client = client
  historiqueOuvert.value = true
}

async function toggleBlocage(client: any) {
  await api.patch(`/admin/clients/${client.id}/bloquer`)
  await charger()
}

async function supprimer(client: any) {
  if (!confirm(`Supprimer le compte de ${client.prenom} ${client.nom} ?`)) return
  await api.del(`/admin/clients/${client.id}`)
  await charger()
}

const data = computed(() => (onglet.value === 'compte' ? clientsData.value : invitesData.value))
</script>

<template>
  <div>
    <h1 class="text-2xl font-black">Gestion des clients</h1>

    <div class="mt-5 flex gap-2">
      <button class="rounded-lg px-4 py-2 text-sm font-medium" :class="onglet === 'compte' ? 'bg-orange-500 text-noir' : 'border border-noir-border'" @click="onglet = 'compte'">Clients avec compte</button>
      <button class="rounded-lg px-4 py-2 text-sm font-medium" :class="onglet === 'invites' ? 'bg-orange-500 text-noir' : 'border border-noir-border'" @click="onglet = 'invites'">Clients sans compte (invites)</button>
    </div>

    <input v-model="recherche" type="text" placeholder="Rechercher par nom ou email..." class="input-field mt-4 max-w-sm" />

    <!-- Clients avec compte -->
    <div v-if="onglet === 'compte'" class="mt-6 overflow-x-auto card">
      <table class="w-full text-sm">
        <thead class="border-b border-noir-border text-left text-blanc-muted">
          <tr><th class="p-3">Client</th><th class="p-3">Contact</th><th class="p-3">Commandes</th><th class="p-3">Statut</th><th class="p-3">Actions</th></tr>
        </thead>
        <tbody>
          <tr v-for="c in clientsData?.data ?? []" :key="c.id" class="border-b border-noir-border/50">
            <td class="p-3">{{ c.prenom }} {{ c.nom }}</td>
            <td class="p-3">{{ c.email }}<br /><span class="text-xs text-blanc-muted">{{ c.telephone }}</span></td>
            <td class="p-3">{{ c.orders_count }}</td>
            <td class="p-3">
              <span class="badge" :class="c.is_blocked ? 'bg-red-500/10 text-red-400' : 'bg-green-500/10 text-green-400'">
                {{ c.is_blocked ? 'Bloque' : 'Actif' }}
              </span>
            </td>
            <td class="space-x-2 p-3">
              <button class="text-orange-400 hover:underline" @click="voirHistorique(c)">Historique</button>
              <button class="text-yellow-400 hover:underline" @click="toggleBlocage(c)">{{ c.is_blocked ? 'Debloquer' : 'Bloquer' }}</button>
              <button class="text-red-400 hover:underline" @click="supprimer(c)">Supprimer</button>
            </td>
          </tr>
        </tbody>
      </table>
      <p v-if="!chargement && !clientsData?.data?.length" class="p-6 text-center text-blanc-muted">Aucun client trouve.</p>
    </div>

    <!-- Clients invites -->
    <div v-else class="mt-6 overflow-x-auto card">
      <table class="w-full text-sm">
        <thead class="border-b border-noir-border text-left text-blanc-muted">
          <tr><th class="p-3">Client</th><th class="p-3">Contact</th><th class="p-3">Nb commandes</th><th class="p-3">Total depense</th><th class="p-3">Actions</th></tr>
        </thead>
        <tbody>
          <tr v-for="c in invitesData?.data ?? []" :key="c.client_email" class="border-b border-noir-border/50">
            <td class="p-3">{{ c.client_prenom }} {{ c.client_nom }}</td>
            <td class="p-3">{{ c.client_email }}<br /><span class="text-xs text-blanc-muted">{{ c.client_telephone }}</span></td>
            <td class="p-3">{{ c.nombre_commandes }}</td>
            <td class="p-3 font-semibold text-orange-400">{{ Number(c.total_depense).toLocaleString('fr-FR') }} FCFA</td>
            <td class="p-3"><button class="text-orange-400 hover:underline" @click="voirHistoriqueInvite(c)">Historique</button></td>
          </tr>
        </tbody>
      </table>
      <p v-if="!chargement && !invitesData?.data?.length" class="p-6 text-center text-blanc-muted">Aucun client invite trouve.</p>
    </div>

    <div v-if="data && data.last_page > 1" class="mt-6 flex justify-center gap-2">
      <button v-for="p in data.last_page" :key="p" class="h-9 w-9 rounded-lg text-sm"
        :class="page === p ? 'bg-orange-500 text-noir' : 'border border-noir-border'" @click="page = p">{{ p }}</button>
    </div>

    <!-- Modal historique -->
    <div v-if="historiqueOuvert" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @click.self="historiqueOuvert = false">
      <div class="card max-h-[85vh] w-full max-w-2xl overflow-y-auto p-6">
        <div class="flex items-center justify-between">
          <h2 class="text-xl font-bold">Historique des achats</h2>
          <button class="text-blanc-muted hover:text-white" @click="historiqueOuvert = false">&times;</button>
        </div>
        <p class="mt-2 text-sm text-blanc-muted">
          {{ historique?.nombre_commandes }} commande(s) &middot; Total depense : {{ Number(historique?.total_depense ?? 0).toLocaleString('fr-FR') }} FCFA
        </p>

        <div class="mt-4 space-y-3">
          <div v-for="cmd in historique?.commandes" :key="cmd.id" class="rounded-lg border border-noir-border p-3">
            <div class="flex justify-between text-sm font-semibold">
              <span>{{ cmd.numero_commande }}</span>
              <span>{{ new Date(cmd.created_at).toLocaleDateString('fr-FR') }}</span>
            </div>
            <div v-for="item in cmd.items" :key="item.id" class="mt-1 flex justify-between text-xs text-blanc-muted">
              <span>{{ item.nom_produit }} x{{ item.quantite }}</span>
              <span>{{ Number(item.sous_total).toLocaleString('fr-FR') }} FCFA</span>
            </div>
            <div class="mt-1 text-right text-sm font-bold text-orange-400">{{ Number(cmd.total).toLocaleString('fr-FR') }} FCFA</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
