import type { Href } from 'expo-router'
import { useSession } from './session'

/** Where someone belongs right now: welcome, onboarding or Home. */
export function useHomeRoute(): Href {
  const { status, me } = useSession()
  if (status !== 'signed-in') return '/welcome'
  return me?.needs_onboarding ? '/campus' : '/'
}
