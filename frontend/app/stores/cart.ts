import { computed } from 'vue'
import { defineStore } from 'pinia'
import { useStorage } from '@vueuse/core'

interface CartItem {
  product_id: number
  nom: string
  image: string | null
  prix: number
  quantite: number
  stock: number
}

type NewCartItem = Omit<CartItem, 'quantite'>

export const useCartStore = defineStore('cart', () => {
  const items = useStorage<CartItem[]>('cart_items', [])

  const nombreArticles = computed(() =>
    items.value.reduce((acc, item) => acc + item.quantite, 0)
  )

  const sousTotal = computed(() =>
    items.value.reduce((acc, item) => acc + item.prix * item.quantite, 0)
  )

  const fraisLivraison = computed(() =>
    sousTotal.value >= 100000 || sousTotal.value === 0 ? 0 : 2000
  )

  const total = computed(() => sousTotal.value + fraisLivraison.value)

  function ajouter(item: NewCartItem, quantite = 1) {
    const existant = items.value.find((i) => i.product_id === item.product_id)
    if (existant) {
      existant.quantite = Math.min(existant.quantite + quantite, existant.stock)
    } else {
      items.value.push({ ...item, quantite: Math.min(quantite, item.stock) })
    }
  }

  function modifierQuantite(productId: number, quantite: number) {
    const item = items.value.find((i) => i.product_id === productId)
    if (item) {
      item.quantite = Math.max(1, Math.min(quantite, item.stock))
    }
  }

  function retirer(productId: number) {
    items.value = items.value.filter((i) => i.product_id !== productId)
  }

  function vider() {
    items.value = []
  }

  return {
    items,
    nombreArticles,
    sousTotal,
    fraisLivraison,
    total,
    ajouter,
    modifierQuantite,
    retirer,
    vider,
  }
})
