<script setup lang="ts">
definePageMeta({ layout: 'dashboard', middleware: 'admin' })

const api = useApi()
const page = ref(1)

const { data, refresh } = await useAsyncData('journal', () => api.get('/admin/activity-logs', { page: page.value, par_page: 20 }))
watch(page, () => refresh())

const logs = computed(() => data.value?.data ?? [])

const actionsLabels: Record<string, string> = {
  connexion: 'Connexion',
  produit_ajoute: 'Produit ajoute',
  produit_modifie: 'Produit modifie',
  produit_supprime: 'Produit supprime',
  commande_statut_modifie: 'Statut de commande modifie',
  client_bloque: 'Client bloque',
  client_debloque: 'Client debloque',
  client_supprime: 'Client supprime',
  staff_cree: 'Membre du staff cree',
  staff_bloque: 'Membre du staff bloque',
  staff_debloque: 'Membre du staff debloque',
  staff_supprime: 'Membre du staff supprime',
}
</script>

<template>
  <div>
    <h1 class="text-2xl font-black">Journal d'activite</h1>
    <p class="text-blanc-muted">Historique de toutes les actions importantes effectuees sur la plateforme.</p>

    <div class="mt-6 space-y-3">
      <div v-for="log in logs" :key="log.id" class="card flex items-start justify-between p-4">
        <div>
          <p class="font-medium">{{ actionsLabels[log.action] || log.action }}</p>
          <p class="text-sm text-blanc-muted">{{ log.description }}</p>
          <p class="text-xs text-blanc-muted">Par {{ log.user ? `${log.user.prenom} ${log.user.nom}` : 'Systeme' }}</p>
        </div>
        <span class="shrink-0 text-xs text-blanc-muted">{{ new Date(log.created_at).toLocaleString('fr-FR') }}</span>
      </div>
      <p v-if="!logs.length" class="card p-8 text-center text-blanc-muted">Aucune activite enregistree.</p>
    </div>

    <div v-if="data && data.last_page > 1" class="mt-6 flex justify-center gap-2">
      <button v-for="p in data.last_page" :key="p" class="h-9 w-9 rounded-lg text-sm"
        :class="page === p ? 'bg-orange-500 text-noir' : 'border border-noir-border'" @click="page = p">{{ p }}</button>
    </div>
  </div>
</template>
