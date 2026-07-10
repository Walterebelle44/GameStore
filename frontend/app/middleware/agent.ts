export default defineNuxtRouteMiddleware(() => {
  const auth = useAuthStore()
  const role = auth.user?.role

  // L'espace agent est accessible aux agents ET aux administrateurs
  if (!auth.token || (role !== 'agent' && role !== 'admin')) {
    return navigateTo('/connexion')
  }
})