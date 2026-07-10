<script setup lang="ts">
const auth = useAuthStore()
const route = useRoute()

const liensAgent = [
  { to: '/agent', label: 'Tableau de bord', icon: 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z' },
  { to: '/agent/commandes', label: 'Commandes', icon: 'M9 2a1 1 0 00-1 1v1H5a2 2 0 00-2 2v13a2 2 0 002 2h14a2 2 0 002-2V6a2 2 0 00-2-2h-3V3a1 1 0 00-1-1H9z' },
  { to: '/agent/produits', label: 'Produits', icon: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4' },
  { to: '/agent/clients', label: 'Clients', icon: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14c-4.418 0-8 2.239-8 5v1h16v-1c0-2.761-3.582-5-8-5z' },
]

const liensAdmin = [
  { to: '/admin', label: 'Vue globale', icon: 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z' },
  { to: '/admin/staff', label: 'Agents & Admins', icon: 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m5-4.13a4 4 0 100-8 4 4 0 000 8zm6 4a4 4 0 10-8 0' },
  { to: '/admin/journal', label: "Journal d'activite", icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z' },
]

// IMPORTANT : le role est sur auth.user.role, PAS auth.user.isAdmin (qui n'existe pas)
const liens = computed(() => (auth.isAdmin ? [...liensAgent, ...liensAdmin] : liensAgent))

async function seDeconnecter() {
  await auth.logout()
}
</script>

<template>
  <div class="min-h-screen bg-noir text-blanc-fort flex">
    <aside class="hidden w-64 shrink-0 border-r border-noir-border bg-noir-soft lg:block">
      <div class="border-b border-noir-border px-5 py-4">
        <NuxtLink to="/" class="text-lg font-black"><span class="text-orange-500">Game</span>Store</NuxtLink>
        <p class="mt-0.5 text-xs text-blanc-muted">{{ auth.isAdmin ? 'Espace Administrateur' : 'Espace Agent' }}</p>
      </div>
      <nav class="space-y-1 p-3">
        <NuxtLink
          v-for="lien in liens" :key="lien.to" :to="lien.to"
          class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors"
          :class="route.path === lien.to ? 'bg-orange-500 text-noir' : 'text-blanc-faible hover:bg-noir-card hover:text-orange-400'"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" :d="lien.icon" />
          </svg>
          {{ lien.label }}
        </NuxtLink>
      </nav>
      <div class="absolute bottom-0 w-64 border-t border-noir-border p-4">
        <p class="text-sm font-semibold">{{ auth.nomComplet }}</p>
        <p class="text-xs text-blanc-muted">{{ auth.user?.email }}</p>
        <button class="btn-secondary mt-3 w-full !py-2 text-sm" @click="seDeconnecter">Deconnexion</button>
      </div>
    </aside>

    <div class="flex-1">
      <header class="flex items-center justify-between border-b border-noir-border bg-noir-soft px-4 py-3 lg:hidden">
        <NuxtLink to="/" class="text-lg font-black"><span class="text-orange-500">Game</span>Store</NuxtLink>
        <button class="btn-secondary !px-3 !py-1.5 text-xs" @click="seDeconnecter">Deconnexion</button>
      </header>
      <main class="p-4 sm:p-6 lg:p-8">
        <slot />
      </main>
    </div>
  </div>
</template>