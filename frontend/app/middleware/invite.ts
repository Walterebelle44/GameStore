export default defineNuxtRouteMiddleware(() => {
  const auth = useAuthStore()

  if (auth.isAuthenticated) {
    if (auth.isAdmin) return navigateTo('/admin')
    if (auth.isAgent) return navigateTo('/agent')
    return navigateTo('/compte')
  }
})
