<script setup lang="ts">
definePageMeta({ middleware: 'invite' })

const api = useApi()
const auth = useAuthStore()
const router = useRouter()

const form = reactive({
  nom: '', prenom: '', email: '', telephone: '', adresse: '', ville: '',
  password: '', password_confirmation: '',
})
const enCours = ref(false)
const erreurs = ref<Record<string, string[]>>({})
const erreurGenerale = ref('')

async function soumettre() {
  enCours.value = true
  erreurs.value = {}
  erreurGenerale.value = ''
  try {
    const res = await api.post('/auth/register', form)
    // Pinia store doesn't have setSession; assign values directly
    auth.user = res.user
    auth.token = res.token
    router.push('/compte')
  } catch (e: any) {
    if (e?.data?.errors) erreurs.value = e.data.errors
    else erreurGenerale.value = e?.data?.message || 'Une erreur est survenue.'
  } finally {
    enCours.value = false
  }
}
</script>

<template>
  <div class="mx-auto max-w-lg px-4 py-12 sm:px-6">
    <div class="card p-8">
      <h1 class="text-2xl font-black">Creer un compte</h1>
      <p class="mt-1 text-sm text-blanc-muted">Rejoignez GameStore pour suivre vos commandes facilement.</p>

      <form class="mt-6 space-y-4" @submit.prevent="soumettre">
        <div v-if="erreurGenerale" class="rounded-lg bg-red-500/10 p-3 text-sm text-red-400">{{ erreurGenerale }}</div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="label-field">Nom</label>
            <input v-model="form.nom" type="text" class="input-field" required />
            <p v-if="erreurs.nom" class="mt-1 text-xs text-red-400">{{ erreurs.nom[0] }}</p>
          </div>
          <div>
            <label class="label-field">Prenom</label>
            <input v-model="form.prenom" type="text" class="input-field" required />
            <p v-if="erreurs.prenom" class="mt-1 text-xs text-red-400">{{ erreurs.prenom[0] }}</p>
          </div>
        </div>

        <div>
          <label class="label-field">Email</label>
          <input v-model="form.email" type="email" class="input-field" required />
          <p v-if="erreurs.email" class="mt-1 text-xs text-red-400">{{ erreurs.email[0] }}</p>
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="label-field">Telephone</label>
            <input v-model="form.telephone" type="tel" class="input-field" />
          </div>
          <div>
            <label class="label-field">Ville</label>
            <input v-model="form.ville" type="text" class="input-field" />
          </div>
        </div>

        <div>
          <label class="label-field">Adresse</label>
          <input v-model="form.adresse" type="text" class="input-field" />
        </div>

        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="label-field">Mot de passe</label>
            <input v-model="form.password" type="password" class="input-field" required />
            <p v-if="erreurs.password" class="mt-1 text-xs text-red-400">{{ erreurs.password[0] }}</p>
          </div>
          <div>
            <label class="label-field">Confirmer</label>
            <input v-model="form.password_confirmation" type="password" class="input-field" required />
          </div>
        </div>

        <button type="submit" :disabled="enCours" class="btn-primary w-full">
          {{ enCours ? 'Creation...' : 'Creer mon compte' }}
        </button>
      </form>

      <p class="mt-5 text-center text-sm text-blanc-muted">
        Deja un compte ? <NuxtLink to="/connexion" class="text-orange-400 hover:underline">Se connecter</NuxtLink>
      </p>
    </div>
  </div>
</template>
