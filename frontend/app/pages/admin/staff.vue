<script setup lang="ts">
definePageMeta({ layout: 'dashboard', middleware: 'admin' })

const api = useApi()
const auth = useAuthStore()

const filtres = reactive({ role: '', recherche: '', page: 1 })
const staffData = ref<any>(null)
const chargement = ref(false)

async function charger() {
  chargement.value = true
  try {
    staffData.value = await api.get('/admin/staff', {
      role: filtres.role || undefined, recherche: filtres.recherche || undefined,
      page: filtres.page, par_page: 10,
    })
  } finally {
    chargement.value = false
  }
}
watch(() => [filtres.role, filtres.recherche], () => { filtres.page = 1; charger() })
watch(() => filtres.page, charger)
await charger()

const modalOuverte = ref(false)
const modeEdition = ref(false)
const staffEnCours = ref<any>(null)
const erreurs = ref<Record<string, string[]>>({})
const form = reactive({ nom: '', prenom: '', email: '', telephone: '', password: '', role: 'agent' })

function ouvrirCreation() {
  Object.assign(form, { nom: '', prenom: '', email: '', telephone: '', password: '', role: 'agent' })
  erreurs.value = {}
  modeEdition.value = false
  modalOuverte.value = true
}

function ouvrirEdition(u: any) {
  Object.assign(form, { nom: u.nom, prenom: u.prenom, email: u.email, telephone: u.telephone, password: '', role: u.role })
  erreurs.value = {}
  modeEdition.value = true
  staffEnCours.value = u
  modalOuverte.value = true
}

async function enregistrer() {
  erreurs.value = {}
  try {
    if (modeEdition.value) {
      const payload: any = { ...form }
      if (!payload.password) delete payload.password
      await api.put(`/admin/staff/${staffEnCours.value.id}`, payload)
    } else {
      await api.post('/admin/staff', form)
    }
    modalOuverte.value = false
    await charger()
  } catch (e: any) {
    if (e?.data?.errors) erreurs.value = e.data.errors
  }
}

async function toggleBlocage(u: any) {
  await api.patch(`/admin/staff/${u.id}/bloquer`)
  await charger()
}

async function supprimer(u: any) {
  if (!confirm(`Supprimer le compte de ${u.prenom} ${u.nom} ?`)) return
  await api.del(`/admin/staff/${u.id}`)
  await charger()
}
</script>

<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-2xl font-black">Agents & Administrateurs</h1>
      <button class="btn-primary" @click="ouvrirCreation">+ Ajouter un membre du staff</button>
    </div>

    <div class="mt-5 flex flex-wrap gap-3">
      <input v-model="filtres.recherche" type="text" placeholder="Rechercher..." class="input-field max-w-xs" />
      <select v-model="filtres.role" class="input-field w-auto">
        <option value="">Tous les roles</option>
        <option value="agent">Agents</option>
        <option value="admin">Administrateurs</option>
      </select>
    </div>

    <div class="mt-6 overflow-x-auto card">
      <table class="w-full text-sm">
        <thead class="border-b border-noir-border text-left text-blanc-muted">
          <tr><th class="p-3">Nom</th><th class="p-3">Email</th><th class="p-3">Role</th><th class="p-3">Statut</th><th class="p-3">Actions</th></tr>
        </thead>
        <tbody>
          <tr v-for="u in staffData?.data ?? []" :key="u.id" class="border-b border-noir-border/50">
            <td class="p-3">{{ u.prenom }} {{ u.nom }}</td>
            <td class="p-3">{{ u.email }}</td>
            <td class="p-3"><span class="badge" :class="u.role === 'admin' ? 'bg-orange-500/10 text-orange-400' : 'bg-blue-500/10 text-blue-400'">{{ u.role === 'admin' ? 'Administrateur' : 'Agent' }}</span></td>
            <td class="p-3"><span class="badge" :class="u.is_blocked ? 'bg-red-500/10 text-red-400' : 'bg-green-500/10 text-green-400'">{{ u.is_blocked ? 'Bloque' : 'Actif' }}</span></td>
            <td class="space-x-2 p-3">
              <button class="text-orange-400 hover:underline" @click="ouvrirEdition(u)">Modifier</button>
              <button v-if="u.id !== auth.user?.id" class="text-yellow-400 hover:underline" @click="toggleBlocage(u)">{{ u.is_blocked ? 'Debloquer' : 'Bloquer' }}</button>
              <button v-if="u.id !== auth.user?.id" class="text-red-400 hover:underline" @click="supprimer(u)">Supprimer</button>
            </td>
          </tr>
        </tbody>
      </table>
      <p v-if="!chargement && !staffData?.data?.length" class="p-6 text-center text-blanc-muted">Aucun resultat.</p>
    </div>

    <div v-if="staffData && staffData.last_page > 1" class="mt-6 flex justify-center gap-2">
      <button v-for="p in staffData.last_page" :key="p" class="h-9 w-9 rounded-lg text-sm"
        :class="filtres.page === p ? 'bg-orange-500 text-noir' : 'border border-noir-border'" @click="filtres.page = p">{{ p }}</button>
    </div>

    <!-- Modal formulaire -->
    <div v-if="modalOuverte" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @click.self="modalOuverte = false">
      <form class="card w-full max-w-md p-6" @submit.prevent="enregistrer">
        <h2 class="text-xl font-bold">{{ modeEdition ? 'Modifier le membre' : 'Ajouter un membre du staff' }}</h2>

        <div class="mt-4 space-y-4">
          <div class="grid grid-cols-2 gap-4">
            <div><label class="label-field">Nom</label><input v-model="form.nom" type="text" class="input-field" required /></div>
            <div><label class="label-field">Prenom</label><input v-model="form.prenom" type="text" class="input-field" required /></div>
          </div>
          <div><label class="label-field">Email</label><input v-model="form.email" type="email" class="input-field" required />
            <p v-if="erreurs.email" class="mt-1 text-xs text-red-400">{{ erreurs.email[0] }}</p>
          </div>
          <div><label class="label-field">Telephone</label><input v-model="form.telephone" type="tel" class="input-field" /></div>
          <div>
            <label class="label-field">{{ modeEdition ? 'Nouveau mot de passe (optionnel)' : 'Mot de passe' }}</label>
            <input v-model="form.password" type="password" class="input-field" :required="!modeEdition" />
          </div>
          <div>
            <label class="label-field">Role</label>
            <select v-model="form.role" class="input-field">
              <option value="agent">Agent</option>
              <option value="admin">Administrateur</option>
            </select>
          </div>
        </div>

        <div class="mt-6 flex gap-3">
          <button type="submit" class="btn-primary flex-1">Enregistrer</button>
          <button type="button" class="btn-secondary flex-1" @click="modalOuverte = false">Annuler</button>
        </div>
      </form>
    </div>
  </div>
</template>
