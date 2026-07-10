export function useApi() {
  const config = useRuntimeConfig()
  const authStore = useAuthStore()

  function buildHeaders(isFormData = false): HeadersInit {
    const headers: Record<string, string> = { Accept: 'application/json' }
    if (!isFormData) headers['Content-Type'] = 'application/json'
    if (authStore.token) headers.Authorization = `Bearer ${authStore.token}`
    return headers
  }

  async function request<T = any>(
    path: string,
    options: { method?: string; body?: any; params?: Record<string, any>; isFormData?: boolean } = {}
  ): Promise<T> {
    const { method = 'GET', body, params, isFormData = false } = options

    try {
      const data = await $fetch<T>(path, {
        baseURL: config.public.apiBase,
        method: method as any,
        headers: buildHeaders(isFormData),
        body: isFormData ? body : body ? JSON.stringify(body) : undefined,
        query: params,
      })
      return data
    } catch (error: any) {
      if (error?.status === 401 || error?.response?.status === 401) {
        authStore.clearSession()
        await navigateTo('/connexion')
      }
      throw error
    }
  }

  return {
    get: <T = any>(path: string, params?: Record<string, any>) => request<T>(path, { method: 'GET', params }),
    post: <T = any>(path: string, body?: any, isFormData = false) => request<T>(path, { method: 'POST', body, isFormData }),
    put: <T = any>(path: string, body?: any) => request<T>(path, { method: 'PUT', body }),
    patch: <T = any>(path: string, body?: any) => request<T>(path, { method: 'PATCH', body }),
    del: <T = any>(path: string) => request<T>(path, { method: 'DELETE' }),
  }
}