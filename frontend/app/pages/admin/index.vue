<script setup lang="ts">
definePageMeta({ layout: 'dashboard', middleware: 'admin' })

const api = useApi()
const { data } = await useAsyncData('admin-stats', () => api.get('/admin/dashboard/stats'))
const stats = computed(() => data.value ?? {})

const cartes = computed(() => [
  { label: 'Commandes totales', valeur: stats.value.total_commandes ?? 0 },
  { label: "Chiffre d'affaires", valeur: `${Number(stats.value.chiffre_affaires ?? 0).toLocaleString('fr-FR')} FCFA` },
  { label: 'Produits au catalogue', valeur: stats.value.total_produits ?? 0 },
  { label: 'Clients enregistres', valeur: stats.value.total_clients ?? 0 },
])
</script>

<template>
  <div>
    <h1 class="text-2xl font-black">Controle global de la plateforme</h1>
    <p class="text-blanc-muted">Vous avez acces a l'ensemble des fonctionnalites : catalogue, commandes, clients, et gestion du personnel.</p>

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
      <div v-for="c in cartes" :key="c.label" class="card p-5">
        <p class="text-xs text-blanc-muted">{{ c.label }}</p>
        <p class="mt-1 text-2xl font-bold text-orange-400">{{ c.valeur }}</p>
      </div>
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
      <NuxtLink to="/agent/commandes" class="card p-5 hover:border-orange-500"><p class="font-semibold">Commandes</p><p class="text-sm text-blanc-muted">Traiter et suivre les commandes clients</p></NuxtLink>
      <NuxtLink to="/agent/produits" class="card p-5 hover:border-orange-500"><p class="font-semibold">Catalogue</p><p class="text-sm text-blanc-muted">Ajouter, modifier, supprimer des produits</p></NuxtLink>
      <NuxtLink to="/agent/clients" class="card p-5 hover:border-orange-500"><p class="font-semibold">Clients</p><p class="text-sm text-blanc-muted">Gerer les comptes clients et leur historique</p></NuxtLink>
      <NuxtLink to="/admin/staff" class="card p-5 hover:border-orange-500"><p class="font-semibold">Agents & Administrateurs</p><p class="text-sm text-blanc-muted">Ajouter, bloquer ou supprimer des membres du staff</p></NuxtLink>
      <NuxtLink to="/admin/journal" class="card p-5 hover:border-orange-500"><p class="font-semibold">Journal d'activite</p><p class="text-sm text-blanc-muted">Historique complet des actions sur la plateforme</p></NuxtLink>
    </div>
  </div>
</template>
