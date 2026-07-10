<script setup lang="ts">
definePageMeta({ middleware: 'invite' })

const api = useApi()
const auth = useAuthStore()

const form = reactive({ email: '', password: '' })
const enCours = ref(false)
const erreur = ref('')

async function soumettre() {
  enCours.value = true
  erreur.value = ''
  try {
    const res = await api.post('/auth/login', form)
    // Pinia store does not expose setSession; assign properties directly
    auth.user = res.user
    auth.token = res.token

    // On attend le prochain tick pour etre certain que le store Pinia
    // est bien a jour avant que les middlewares de route ne s'executent.
    await nextTick()

    if (auth.isAdmin) {
      await navigateTo('/admin')
    } else if (auth.isAgent) {
      await navigateTo('/agent')
    } else {
      await navigateTo('/compte')
    }
  } catch (e: any) {
    erreur.value = e?.data?.message || 'Identifiants incorrects.'
  } finally {
    enCours.value = false
  }
}
</script>

<template>
  <div class="mx-auto flex min-h-[70vh] max-w-md items-center px-4 sm:px-6">
    <div class="card w-full p-8">
      <h1 class="text-2xl font-black">Connexion</h1>
      <p class="mt-1 text-sm text-blanc-muted">Accedez a votre compte GameStore.</p>

      <form class="mt-6 space-y-4" @submit.prevent="soumettre">
        <div v-if="erreur" class="rounded-lg bg-red-500/10 p-3 text-sm text-red-400">{{ erreur }}</div>
        <div>
          <label class="label-field">Email</label>
          <input v-model="form.email" type="email" class="input-field" required />
        </div>
        <div>
          <label class="label-field">Mot de passe</label>
          <input v-model="form.password" type="password" class="input-field" required />
        </div>
        <button type="submit" :disabled="enCours" class="btn-primary w-full">
          {{ enCours ? 'Connexion...' : 'Se connecter' }}
        </button>
      </form>

      <p class="mt-5 text-center text-sm text-blanc-muted">
        Pas encore de compte ? <NuxtLink to="/inscription" class="text-orange-400 hover:underline">S'inscrire</NuxtLink>
      </p>
    </div>
  </div>
</template>
