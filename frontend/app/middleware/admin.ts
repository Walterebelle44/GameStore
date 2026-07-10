export default defineNuxtRouteMiddleware(() => {
  const auth = useAuthStore()
  if (!auth.user || !auth.token) {
    return navigateTo('/connexion')
  }
})
