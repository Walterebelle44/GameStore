<script setup lang="ts">
definePageMeta({ layout: 'dashboard', middleware: 'agent' })

const api = useApi()
const { data } = await useAsyncData('agent-stats', () => api.get('/admin/dashboard/stats'))
const stats = computed(() => data.value ?? {})

const cartes = computed(() => [
  { label: 'Commandes totales', valeur: stats.value.total_commandes ?? 0, couleur: 'text-orange-400' },
  { label: 'En attente', valeur: stats.value.commandes_en_attente ?? 0, couleur: 'text-yellow-400' },
  { label: 'Livrees', valeur: stats.value.commandes_livrees ?? 0, couleur: 'text-green-400' },
  { label: "Chiffre d'affaires", valeur: `${Number(stats.value.chiffre_affaires ?? 0).toLocaleString('fr-FR')} FCFA`, couleur: 'text-orange-400' },
  { label: 'Produits au catalogue', valeur: stats.value.total_produits ?? 0, couleur: 'text-blanc-fort' },
  { label: 'Produits en rupture', valeur: stats.value.produits_rupture ?? 0, couleur: 'text-red-400' },
  { label: 'Clients enregistres', valeur: stats.value.total_clients ?? 0, couleur: 'text-blanc-fort' },
])
</script>

<template>
  <div>
    <h1 class="text-2xl font-black">Tableau de bord</h1>
    <p class="text-blanc-muted">Vue d'ensemble de l'activite GameStore.</p>

    <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
      <div v-for="c in cartes" :key="c.label" class="card p-5">
        <p class="text-xs text-blanc-muted">{{ c.label }}</p>
        <p class="mt-1 text-2xl font-bold" :class="c.couleur">{{ c.valeur }}</p>
      </div>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
      <div class="card p-5">
        <h2 class="mb-3 font-semibold">Produits les plus vendus</h2>
        <div v-for="p in stats.produits_plus_vendus" :key="p.nom_produit" class="flex justify-between border-b border-noir-border/50 py-2 text-sm">
          <span>{{ p.nom_produit }}</span>
          <span class="font-semibold text-orange-400">{{ p.total_vendu }} vendu(s)</span>
        </div>
        <p v-if="!stats.produits_plus_vendus?.length" class="text-sm text-blanc-muted">Aucune vente pour le moment.</p>
      </div>

      <div class="card p-5">
        <h2 class="mb-3 font-semibold">Repartition des commandes par statut</h2>
        <div v-for="(total, statut) in stats.commandes_par_statut" :key="statut" class="flex justify-between border-b border-noir-border/50 py-2 text-sm">
          <span class="capitalize">{{ String(statut).replace('_', ' ') }}</span>
          <span class="font-semibold">{{ total }}</span>
        </div>
      </div>
    </div>

    <div class="mt-8 flex gap-3">
      <NuxtLink to="/agent/commandes" class="btn-primary">Gerer les commandes</NuxtLink>
      <NuxtLink to="/agent/produits" class="btn-secondary">Gerer le catalogue</NuxtLink>
      <NuxtLink to="/agent/clients" class="btn-secondary">Gerer les clients</NuxtLink>
    </div>
  </div>
</template>
