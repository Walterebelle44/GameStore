<script setup lang="ts">
const numero = ref('')
const router = useRouter()

function rechercher() {
  if (numero.value.trim()) {
    router.push(`/suivi/${numero.value.trim()}`)
  }
}
</script>

<template>
  <div class="mx-auto max-w-xl px-4 py-16 sm:px-6">
    <h1 class="text-center text-3xl font-black">Suivre ma commande</h1>
    <p class="mt-2 text-center text-blanc-muted">Entrez votre numero de commande (recu par email ou sur votre bon de commande).</p>

    <form class="card mt-8 flex gap-3 p-5" @submit.prevent="rechercher">
      <input v-model="numero" type="text" placeholder="Ex: CMD-20260707-A1B2C3" class="input-field" required />
      <button type="submit" class="btn-primary shrink-0">Rechercher</button>
    </form>
  </div>
</template>
