import type { Schemas } from '@afterhours/api-client'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Image } from 'expo-image'
import * as SecureStore from 'expo-secure-store'
import { createContext, useCallback, useContext, useEffect, useMemo, useState, type PropsWithChildren } from 'react'
import { clearAppLock } from '@/features/applock/store'
import { unregisterPush } from '@/features/notifications/push'
import { api, setApiToken, unwrap } from './api'

const TOKEN_KEY = 'session.token'
export const meKey = ['me'] as const

type Me = Schemas['Me']
type Status = 'loading' | 'signed-out' | 'signed-in'

type Session = {
  status: Status
  me: Me | undefined
  signIn: (token: string, me: Me) => Promise<void>
  signOut: () => Promise<void>
}

const SessionContext = createContext<Session | null>(null)

export function SessionProvider({ children }: PropsWithChildren) {
  const queryClient = useQueryClient()
  const [token, setToken] = useState<string | null | undefined>(undefined)

  useEffect(() => {
    SecureStore.getItemAsync(TOKEN_KEY).then((stored) => {
      setApiToken(stored)
      setToken(stored)
    })
  }, [])

  const me = useQuery({
    queryKey: meKey,
    queryFn: () => unwrap(api.GET('/me')).then((r) => r.data),
    enabled: Boolean(token),
    retry: (count, error) => (error as { message?: string })?.message !== 'Unauthenticated.' && count < 2,
  })

  const clear = useCallback(async () => {
    await Promise.all([Image.clearDiskCache(), Image.clearMemoryCache(), clearAppLock()]).catch(() => undefined)
    await SecureStore.deleteItemAsync(TOKEN_KEY)
    setApiToken(null)
    setToken(null)
    queryClient.clear()
  }, [queryClient])

  // A revoked or expired token signs the device out rather than leaving it stuck.
  useEffect(() => {
    if (me.isError && (me.error as { message?: string })?.message === 'Unauthenticated.') void clear()
  }, [me.isError, me.error, clear])

  const signIn = useCallback(
    async (nextToken: string, user: Me) => {
      await SecureStore.setItemAsync(TOKEN_KEY, nextToken)
      setApiToken(nextToken)
      queryClient.setQueryData(meKey, user)
      setToken(nextToken)
    },
    [queryClient],
  )

  const signOut = useCallback(async () => {
    // Stop pushes to this phone before the token that identifies it is revoked.
    await unregisterPush()
    await api.POST('/auth/logout').catch(() => undefined)
    await clear()
  }, [clear])

  const status: Status =
    token === undefined || (token && me.isPending) ? 'loading' : token && me.data ? 'signed-in' : 'signed-out'

  const value = useMemo(() => ({ status, me: me.data, signIn, signOut }), [status, me.data, signIn, signOut])

  return <SessionContext.Provider value={value}>{children}</SessionContext.Provider>
}

export function useSession(): Session {
  const session = useContext(SessionContext)
  if (!session) throw new Error('useSession must be used inside SessionProvider')
  return session
}

/** Writes an updated account into the cache after any /me mutation. */
export function useSetMe() {
  const queryClient = useQueryClient()
  return useCallback((me: Me) => queryClient.setQueryData(meKey, me), [queryClient])
}
