import type { Schemas } from '@afterhours/api-client'
import { useMutation } from '@tanstack/react-query'
import { api, unwrap } from '@/lib/api'
import { useSetMe } from '@/lib/session'

/** PATCH /me. Pass `deferCache` to hold the cache update, e.g. to play a celebration before routing changes. */
export function useUpdateMe({ deferCache = false } = {}) {
  const setMe = useSetMe()

  return useMutation({
    mutationFn: (body: Schemas['UpdateMeRequest']) => unwrap(api.PATCH('/me', { body })).then((r) => r.data),
    onSuccess: (me) => {
      if (!deferCache) setMe(me)
    },
  })
}
