import { useStorage } from '@vueuse/core'

interface User {
  id: number
  nom: string
  prenom: string
  email: string
  telephone?: string
  adresse?: string
  ville?: string
  role: 'client' | 'agent' | 'admin'
  is_blocked: boolean
}

export const useAuthStore = defineStore('auth', () => {
  // State
  const user = useStorage<User | null>('auth_user', null)
  const token = useStorage<string | null>('auth_token', null)

  // Getters
  const isAuthenticated = computed(() => !!token.value)
  const isClient = computed(() => user.value?.role === 'client')
  const isAgent = computed(() => user.value?.role === 'agent')
  const isAdmin = computed(() => user.value?.role === 'admin')
  const isStaff = computed(() => user.value?.role === 'agent' || user.value?.role === 'admin')
  const nomComplet = computed(() => (user.value ? `${user.value.prenom} ${user.value.nom}` : ''))

  // Actions
  function setSession(newUser: User, newToken: string) {
    user.value = newUser
    token.value = newToken
  }

  function setUser(newUser: User) {
    user.value = newUser
  }

  function clearSession() {
    user.value = null
    token.value = null
  }

  async function logout() {
    const api = useApi()
    try {
      await api.post('/auth/logout')
    } catch {
      // ignore les erreurs reseau, on deconnecte quand meme localement
    }
    clearSession()
    navigateTo('/connexion')
  }

  async function fetchMe() {
    if (!token.value) return
    const api = useApi()
    try {
      const { user: freshUser } = await api.get<{ user: User }>('/auth/me')
      user.value = freshUser
    } catch {
      clearSession()
    }
  }

  return {
    user,
    token,
    isAuthenticated,
    isClient,
    isAgent,
    isAdmin,
    isStaff,
    nomComplet,
    setSession,
    setUser,
    clearSession,
    logout,
    fetchMe,
  }
})