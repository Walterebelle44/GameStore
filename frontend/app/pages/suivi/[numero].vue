<script setup lang="ts">
const route = useRoute()
const api = useApi()

const { data, error } = await useAsyncData(`suivi-${route.params.numero}`, () =>
  api.get(`/orders/track/${route.params.numero}`)
)

const commande = computed(() => data.value?.order)

const etapes = ['en_attente', 'confirmee', 'en_preparation', 'expediee', 'livree']
const labels: Record<string, string> = {
  en_attente: 'Commande recue',
  confirmee: 'Confirmee',
  en_preparation: 'En preparation',
  expediee: 'Expediee',
  livree: 'Livree',
  annulee: 'Annulee',
}

const etapeActuelle = computed(() => etapes.indexOf(commande.value?.statut))
</script>

<template>
  <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
    <div v-if="error" class="card p-8 text-center text-blanc-muted">
      Aucune commande trouvee avec ce numero. Verifiez le numero et reessayez.
      <div class="mt-4"><NuxtLink to="/suivi" class="btn-secondary inline-flex">Nouvelle recherche</NuxtLink></div>
    </div>

    <div v-else-if="commande">
      <h1 class="text-2xl font-black">Commande {{ commande.numero_commande }}</h1>
      <p class="text-blanc-muted">Passee le {{ new Date(commande.created_at).toLocaleDateString('fr-FR') }}</p>

      <div v-if="commande.statut === 'annulee'" class="card mt-6 border-red-500/40 bg-red-500/10 p-5 text-red-400">
        Cette commande a ete annulee.
      </div>

      <div v-else class="card mt-6 p-6">
        <div class="flex justify-between">
          <div v-for="(etape, i) in etapes" :key="etape" class="flex flex-1 flex-col items-center text-center">
            <div
              class="flex h-9 w-9 items-center justify-center rounded-full text-sm font-bold"
              :class="i <= etapeActuelle ? 'bg-orange-500 text-noir' : 'bg-noir-soft text-blanc-muted border border-noir-border'"
            >
              {{ i + 1 }}
            </div>
            <p class="mt-2 text-xs" :class="i <= etapeActuelle ? 'text-orange-400' : 'text-blanc-muted'">{{ labels[etape] }}</p>
            <div v-if="i < etapes.length - 1" class="absolute mt-4 h-0.5 w-full translate-x-1/2" />
          </div>
        </div>
      </div>

      <div class="card mt-6 p-6">
        <h2 class="font-semibold">Articles</h2>
        <div v-for="item in commande.items" :key="item.id" class="mt-3 flex justify-between text-sm text-blanc-faible">
          <span>{{ item.nom_produit }} x{{ item.quantite }}</span>
          <span>{{ Number(item.sous_total).toLocaleString('fr-FR') }} FCFA</span>
        </div>
        <div class="mt-3 flex justify-between border-t border-noir-border pt-3 font-bold">
          <span>Total</span><span class="text-orange-400">{{ Number(commande.total).toLocaleString('fr-FR') }} FCFA</span>
        </div>
      </div>

      <NuxtLink :to="`/commande/confirmation/${commande.numero_commande}`" class="btn-secondary mt-6 inline-flex">
        Voir / imprimer le bon de commande
      </NuxtLink>
    </div>
  </div>
</template>
