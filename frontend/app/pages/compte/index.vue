<script setup lang="ts">
definePageMeta({ middleware: 'client' })

const auth = useAuthStore()
const api = useApi()

const onglet = ref<'commandes' | 'infos' | 'securite'>('commandes')

// ===================== Historique des commandes =====================
const commandes = ref<any[]>([])
const chargementCommandes = ref(true)
const erreurCommandes = ref('')

async function chargerCommandes() {
  chargementCommandes.value = true
  erreurCommandes.value = ''
  try {
    const res = await api.get('/orders/mine')
    commandes.value = res.data ?? []
  } catch (e: any) {
    erreurCommandes.value = e?.data?.message || 'Impossible de charger votre historique de commandes.'
  } finally {
    chargementCommandes.value = false
  }
}
await chargerCommandes()

const statutsCouleurs: Record<string, string> = {
  en_attente: 'bg-yellow-500/10 text-yellow-400',
  confirmee: 'bg-blue-500/10 text-blue-400',
  en_preparation: 'bg-purple-500/10 text-purple-400',
  expediee: 'bg-orange-500/10 text-orange-400',
  livree: 'bg-green-500/10 text-green-400',
  annulee: 'bg-red-500/10 text-red-400',
}
const statutsLabels: Record<string, string> = {
  en_attente: 'En attente', confirmee: 'Confirmee', en_preparation: 'En preparation',
  expediee: 'Expediee', livree: 'Livree', annulee: 'Annulee',
}

// ===================== Modification des informations =====================
const formInfos = reactive({
  nom: auth.user?.nom || '',
  prenom: auth.user?.prenom || '',
  telephone: auth.user?.telephone || '',
  adresse: auth.user?.adresse || '',
  ville: auth.user?.ville || '',
})
const enCoursInfos = ref(false)
const messageInfos = ref('')
const erreurInfos = ref('')
const erreursInfos = ref<Record<string, string[]>>({})

async function enregistrerInfos() {
  enCoursInfos.value = true
  messageInfos.value = ''
  erreurInfos.value = ''
  erreursInfos.value = {}
  try {
    const res = await api.put('/auth/profile', formInfos)
    auth.setUser(res.user)
    messageInfos.value = 'Vos informations ont ete mises a jour avec succes.'
  } catch (e: any) {
    if (e?.data?.errors) erreursInfos.value = e.data.errors
    else erreurInfos.value = e?.data?.message || 'Une erreur est survenue.'
  } finally {
    enCoursInfos.value = false
  }
}

// ===================== Changement de mot de passe =====================
const formPassword = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
})
const enCoursPassword = ref(false)
const messagePassword = ref('')
const erreurPassword = ref('')
const erreursPassword = ref<Record<string, string[]>>({})

async function changerPassword() {
  enCoursPassword.value = true
  messagePassword.value = ''
  erreurPassword.value = ''
  erreursPassword.value = {}
  try {
    await api.put('/auth/password', formPassword)
    messagePassword.value = 'Mot de passe modifie avec succes.'
    formPassword.current_password = ''
    formPassword.password = ''
    formPassword.password_confirmation = ''
  } catch (e: any) {
    if (e?.data?.errors) erreursPassword.value = e.data.errors
    else erreurPassword.value = e?.data?.message || 'Une erreur est survenue.'
  } finally {
    enCoursPassword.value = false
  }
}

// ===================== Deconnexion =====================
async function seDeconnecter() {
  await auth.logout()
}
</script>

<template>
  <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6">
    <div class="card flex flex-wrap items-center justify-between gap-4 p-6">
      <div>
        <h1 class="text-2xl font-black">Bonjour, {{ auth.nomComplet }}</h1>
        <p class="text-sm text-blanc-muted">{{ auth.user?.email }} &middot; {{ auth.user?.telephone || 'Telephone non renseigne' }}</p>
      </div>
      <button class="btn-secondary" @click="seDeconnecter">Deconnexion</button>
    </div>

    <!-- Onglets -->
    <div class="mt-8 flex gap-2 overflow-x-auto">
      <button
        class="shrink-0 rounded-lg px-4 py-2 text-sm font-medium"
        :class="onglet === 'commandes' ? 'bg-orange-500 text-noir' : 'border border-noir-border text-blanc-faible'"
        @click="onglet = 'commandes'"
      >Mes commandes</button>
      <button
        class="shrink-0 rounded-lg px-4 py-2 text-sm font-medium"
        :class="onglet === 'infos' ? 'bg-orange-500 text-noir' : 'border border-noir-border text-blanc-faible'"
        @click="onglet = 'infos'"
      >Mes informations</button>
      <button
        class="shrink-0 rounded-lg px-4 py-2 text-sm font-medium"
        :class="onglet === 'securite' ? 'bg-orange-500 text-noir' : 'border border-noir-border text-blanc-faible'"
        @click="onglet = 'securite'"
      >Securite</button>
    </div>

    <!-- Onglet : Commandes -->
    <div v-if="onglet === 'commandes'" class="mt-6">
      <div v-if="chargementCommandes" class="card p-8 text-center text-blanc-muted">Chargement de votre historique...</div>

      <div v-else-if="erreurCommandes" class="card p-8 text-center text-red-400">
        {{ erreurCommandes }}
        <div class="mt-4"><button class="btn-secondary" @click="chargerCommandes">Reessayer</button></div>
      </div>

      <div v-else-if="commandes.length === 0" class="card p-8 text-center text-blanc-muted">
        Vous n'avez pas encore passe de commande.
        <div class="mt-4"><NuxtLink to="/catalogue" class="btn-primary inline-flex">Decouvrir le catalogue</NuxtLink></div>
      </div>

      <div v-else class="space-y-4">
        <div v-for="cmd in commandes" :key="cmd.id" class="card p-5">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <p class="font-semibold">{{ cmd.numero_commande }}</p>
              <p class="text-xs text-blanc-muted">{{ new Date(cmd.created_at).toLocaleDateString('fr-FR') }} &middot; {{ cmd.items?.length ?? 0 }} article(s)</p>
            </div>
            <span class="badge" :class="statutsCouleurs[cmd.statut]">{{ statutsLabels[cmd.statut] }}</span>
            <span class="font-bold text-orange-400">{{ Number(cmd.total).toLocaleString('fr-FR') }} FCFA</span>
            <div class="flex gap-2">
              <NuxtLink :to="`/suivi/${cmd.numero_commande}`" class="btn-secondary !px-3 !py-1.5 text-xs">Suivre</NuxtLink>
              <NuxtLink :to="`/commande/confirmation/${cmd.numero_commande}`" class="btn-secondary !px-3 !py-1.5 text-xs">Bon de commande</NuxtLink>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Onglet : Informations personnelles -->
    <div v-else-if="onglet === 'infos'" class="mt-6 card max-w-xl p-6">
      <h2 class="text-lg font-bold">Mes informations</h2>
      <p class="text-sm text-blanc-muted">Modifiez vos coordonnees personnelles.</p>

      <form class="mt-5 space-y-4" @submit.prevent="enregistrerInfos">
        <div v-if="messageInfos" class="rounded-lg bg-green-500/10 p-3 text-sm text-green-400">{{ messageInfos }}</div>
        <div v-if="erreurInfos" class="rounded-lg bg-red-500/10 p-3 text-sm text-red-400">{{ erreurInfos }}</div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="label-field">Nom</label>
            <input v-model="formInfos.nom" type="text" class="input-field" required />
            <p v-if="erreursInfos.nom" class="mt-1 text-xs text-red-400">{{ erreursInfos.nom[0] }}</p>
          </div>
          <div>
            <label class="label-field">Prenom</label>
            <input v-model="formInfos.prenom" type="text" class="input-field" required />
            <p v-if="erreursInfos.prenom" class="mt-1 text-xs text-red-400">{{ erreursInfos.prenom[0] }}</p>
          </div>
        </div>

        <div>
          <label class="label-field">Email</label>
          <input :value="auth.user?.email" type="email" class="input-field opacity-60" disabled />
          <p class="mt-1 text-xs text-blanc-muted">L'email ne peut pas etre modifie.</p>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="label-field">Telephone</label>
            <input v-model="formInfos.telephone" type="tel" class="input-field" />
          </div>
          <div>
            <label class="label-field">Ville</label>
            <input v-model="formInfos.ville" type="text" class="input-field" />
          </div>
        </div>

        <div>
          <label class="label-field">Adresse</label>
          <input v-model="formInfos.adresse" type="text" class="input-field" />
        </div>

        <button type="submit" :disabled="enCoursInfos" class="btn-primary w-full">
          {{ enCoursInfos ? 'Enregistrement...' : 'Enregistrer les modifications' }}
        </button>
      </form>
    </div>

    <!-- Onglet : Securite (mot de passe) -->
    <div v-else class="mt-6 card max-w-xl p-6">
      <h2 class="text-lg font-bold">Changer mon mot de passe</h2>
      <p class="text-sm text-blanc-muted">Choisissez un nouveau mot de passe securise.</p>

      <form class="mt-5 space-y-4" @submit.prevent="changerPassword">
        <div v-if="messagePassword" class="rounded-lg bg-green-500/10 p-3 text-sm text-green-400">{{ messagePassword }}</div>
        <div v-if="erreurPassword" class="rounded-lg bg-red-500/10 p-3 text-sm text-red-400">{{ erreurPassword }}</div>

        <div>
          <label class="label-field">Mot de passe actuel</label>
          <input v-model="formPassword.current_password" type="password" class="input-field" required />
          <p v-if="erreursPassword.current_password" class="mt-1 text-xs text-red-400">{{ erreursPassword.current_password[0] }}</p>
        </div>
        <div>
          <label class="label-field">Nouveau mot de passe</label>
          <input v-model="formPassword.password" type="password" class="input-field" required />
          <p v-if="erreursPassword.password" class="mt-1 text-xs text-red-400">{{ erreursPassword.password[0] }}</p>
        </div>
        <div>
          <label class="label-field">Confirmer le nouveau mot de passe</label>
          <input v-model="formPassword.password_confirmation" type="password" class="input-field" required />
        </div>

        <button type="submit" :disabled="enCoursPassword" class="btn-primary w-full">
          {{ enCoursPassword ? 'Modification...' : 'Changer le mot de passe' }}
        </button>
      </form>
    </div>
  </div>
</template>