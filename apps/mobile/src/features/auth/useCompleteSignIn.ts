import type { Schemas } from '@afterhours/api-client'
import { router } from 'expo-router'
import { useCallback } from 'react'
import { haptics } from '@/lib/haptics'
import { useSession } from '@/lib/session'

type Session = { token: string; is_new: boolean; user: Schemas['Me'] }
type Challenge = { two_step: { challenge: string; sent_to: string; dev_code: string | null } }

/** Every sign-in path ends here: either a session, or the 2-step screen for an untrusted device. */
export function useCompleteSignIn() {
  const { signIn } = useSession()

  return useCallback(
    async (data: Session | Challenge) => {
      if ('two_step' in data) {
        const { challenge, sent_to, dev_code } = data.two_step
        router.push({ pathname: '/two-step', params: { challenge, sentTo: sent_to, ...(dev_code ? { devCode: dev_code } : {}) } })
        return
      }
      haptics.success()
      await signIn(data.token, data.user)
    },
    [signIn],
  )
}
