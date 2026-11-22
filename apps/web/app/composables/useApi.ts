import { createApiClient, type ApiClient } from '@afterhours/api-client'

export function useApi(): ApiClient {
  const nuxtApp = useNuxtApp()
  nuxtApp._api ??= createApiClient({
    baseUrl: useRuntimeConfig().public.apiBase,
    credentials: 'include',
  })
  return nuxtApp._api as ApiClient
}

declare module '#app' {
  interface NuxtApp {
    _api?: ApiClient
  }
}
