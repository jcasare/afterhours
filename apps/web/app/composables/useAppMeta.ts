export function useAppMeta() {
  const api = useApi()
  return useAsyncData('app-meta', async () => {
    const { data, error } = await api.GET('/meta')
    if (error) throw createError({ statusCode: 502, statusMessage: 'API unavailable' })
    return data.data
  })
}
