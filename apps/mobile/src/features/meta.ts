import { useQuery } from '@tanstack/react-query'
import Constants from 'expo-constants'
import { api, unwrap } from '@/lib/api'

/** Brand name from the API, falling back to the build's configured name. */
export function useAppName(): string {
  const { data } = useQuery({
    queryKey: ['meta'],
    queryFn: () => unwrap(api.GET('/meta')).then((r) => r.data),
    staleTime: Infinity,
  })
  return data?.name ?? Constants.expoConfig?.name ?? ''
}
