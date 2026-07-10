<script setup lang="ts">
const route = useRoute()
const api = useApi()

const { data } = await useAsyncData(`commande-${route.params.numero}`, () =>
  api.get(`/orders/track/${route.params.numero}`)
)

const commande = computed(() => data.value?.order)

function imprimer() {
  window.print()
}

const statutsLabels: Record<string, string> = {
  en_attente: 'En attente',
  confirmee: 'Confirmee',
  en_preparation: 'En preparation',
  expediee: 'Expediee',
  livree: 'Livree',
  annulee: 'Annulee',
}
</script>

<template>
  <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
    <div class="no-print mb-8 rounded-xl bg-green-500/10 p-5 text-center">
      <h1 class="text-2xl font-black text-green-400">Commande enregistree avec succes !</h1>
      <p class="mt-1 text-blanc-faible">Numero de commande : <strong>{{ commande?.numero_commande }}</strong></p>
      <div class="mt-4 flex justify-center gap-3">
        <button class="btn-primary" @click="imprimer">Imprimer le bon de commande</button>
        <NuxtLink :to="`/suivi/${commande?.numero_commande}`" class="btn-secondary">Suivre ma commande</NuxtLink>
      </div>
    </div>

    <div v-if="commande" id="bon-commande" class="card p-8">
      <div class="flex items-center justify-between border-b border-noir-border pb-4">
        <div>
          <h2 class="text-xl font-black"><span class="text-orange-500">Game</span>Store Cameroun</h2>
          <p class="text-xs text-blanc-muted">Douala, Cameroun &middot; contact@gamestore.cm</p>
        </div>
        <div class="text-right">
          <p class="font-bold">BON DE COMMANDE</p>
          <p class="text-sm text-blanc-muted">N&deg; {{ commande.numero_commande }}</p>
          <p class="text-sm text-blanc-muted">{{ new Date(commande.created_at).toLocaleDateString('fr-FR') }}</p>
        </div>
      </div>

      <div class="mt-5 grid grid-cols-2 gap-4 text-sm">
        <div>
          <p class="font-semibold text-blanc-faible">Client</p>
          <p>{{ commande.client_prenom }} {{ commande.client_nom }}</p>
          <p>{{ commande.client_telephone }}</p>
          <p>{{ commande.client_email }}</p>
        </div>
        <div>
          <p class="font-semibold text-blanc-faible">Livraison</p>
          <p>{{ commande.client_adresse }}</p>
          <p>{{ commande.client_quartier }} {{ commande.client_ville }}</p>
        </div>
      </div>

      <table class="mt-6 w-full text-sm">
        <thead>
          <tr class="border-b border-noir-border text-left text-blanc-muted">
            <th class="py-2">Produit</th>
            <th class="py-2 text-center">Qte</th>
            <th class="py-2 text-right">P.U.</th>
            <th class="py-2 text-right">Sous-total</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in commande.items" :key="item.id" class="border-b border-noir-border/50">
            <td class="py-2">{{ item.nom_produit }}</td>
            <td class="py-2 text-center">{{ item.quantite }}</td>
            <td class="py-2 text-right">{{ Number(item.prix_unitaire).toLocaleString('fr-FR') }}</td>
            <td class="py-2 text-right">{{ Number(item.sous_total).toLocaleString('fr-FR') }}</td>
          </tr>
        </tbody>
      </table>

      <div class="mt-4 ml-auto max-w-xs space-y-1 text-sm">
        <div class="flex justify-between"><span>Sous-total</span><span>{{ Number(commande.sous_total).toLocaleString('fr-FR') }} FCFA</span></div>
        <div class="flex justify-between"><span>Livraison</span><span>{{ Number(commande.frais_livraison).toLocaleString('fr-FR') }} FCFA</span></div>
        <div class="flex justify-between border-t border-noir-border pt-1 font-bold"><span>Total</span><span class="text-orange-400">{{ Number(commande.total).toLocaleString('fr-FR') }} FCFA</span></div>
      </div>

      <div class="mt-6 flex justify-between text-sm">
        <p>Moyen de paiement : <strong>{{ commande.moyen_paiement }}</strong></p>
        <p>Statut : <strong>{{ statutsLabels[commande.statut] }}</strong></p>
      </div>

      <p class="mt-8 text-center text-xs text-blanc-muted">Merci pour votre confiance. Conservez ce bon de commande pour tout suivi.</p>
    </div>
  </div>
</template>
