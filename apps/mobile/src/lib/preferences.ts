import * as SecureStore from 'expo-secure-store'
import { useSyncExternalStore } from 'react'

type Preferences = { lowData: boolean; securityNudgeUntil: number; shareTyping: boolean }

const KEY = 'preferences'
let state: Preferences = { lowData: false, securityNudgeUntil: 0, shareTyping: true }
const listeners = new Set<() => void>()

SecureStore.getItemAsync(KEY).then((raw) => {
  if (raw) set(JSON.parse(raw) as Partial<Preferences>, false)
})

function set(patch: Partial<Preferences>, persist = true) {
  state = { ...state, ...patch }
  listeners.forEach((l) => l())
  if (persist) void SecureStore.setItemAsync(KEY, JSON.stringify(state))
}

export const getPreferences = () => state

/** Small device-only settings. Not synced to the account. */
export function usePreferences() {
  const value = useSyncExternalStore(
    (listener) => {
      listeners.add(listener)
      return () => listeners.delete(listener)
    },
    () => state,
  )
  return [value, set] as const
}
