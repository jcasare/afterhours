import { createContext, useCallback, useContext, useEffect, useRef, useState, type PropsWithChildren } from 'react'
import { AppState, View } from 'react-native'
import { Sticker } from '@/components/Sticker'
import { LockKeyhole } from '@/components/icons'
import { useSession } from '@/lib/session'
import { LockScreen } from './LockScreen'
import { DEFAULT_SETTINGS, loadSettings, saveSettings, type AppLockSettings } from './store'

type AppLock = {
  settings: AppLockSettings
  update: (next: Partial<AppLockSettings>) => Promise<void>
}

const AppLockContext = createContext<AppLock | null>(null)

/**
 * Locks the app on launch and after it has been away longer than the chosen timeout.
 * While the app is inactive, a cover hides its content from the app switcher.
 */
export function AppLockProvider({ children }: PropsWithChildren) {
  const { status } = useSession()
  const [settings, setSettings] = useState<AppLockSettings | null>(null)
  const [locked, setLocked] = useState(false)
  const [covered, setCovered] = useState(false)
  const leftAt = useRef<number | null>(null)

  useEffect(() => {
    loadSettings().then((loaded) => {
      setSettings(loaded)
      setLocked(loaded.enabled)
    })
  }, [])

  // Sign-out wipes the stored lock; forget it in memory too.
  useEffect(() => {
    if (status === 'signed-out') {
      setSettings(DEFAULT_SETTINGS)
      setLocked(false)
    }
  }, [status])

  useEffect(() => {
    const sub = AppState.addEventListener('change', (state) => {
      if (state === 'active') {
        setCovered(false)
        if (settings?.enabled && leftAt.current !== null && Date.now() - leftAt.current >= settings.timeoutMs) setLocked(true)
        leftAt.current = null
      } else {
        setCovered(true)
        leftAt.current ??= Date.now()
      }
    })
    return () => sub.remove()
  }, [settings])

  const update = useCallback(
    async (next: Partial<AppLockSettings>) => {
      const merged = { ...(settings ?? DEFAULT_SETTINGS), ...next }
      await saveSettings(merged)
      setSettings(merged)
    },
    [settings],
  )

  const active = status === 'signed-in' && settings?.enabled

  return (
    <AppLockContext.Provider value={{ settings: settings ?? DEFAULT_SETTINGS, update }}>
      {children}
      {active && locked ? (
        <View className="absolute inset-0">
          <LockScreen settings={settings} onUnlock={() => setLocked(false)} />
        </View>
      ) : active && covered ? (
        <View className="bg-background absolute inset-0 items-center justify-center">
          <Sticker icon={LockKeyhole} size="lg" />
        </View>
      ) : null}
    </AppLockContext.Provider>
  )
}

export function useAppLock(): AppLock {
  const value = useContext(AppLockContext)
  if (!value) throw new Error('useAppLock must be used inside AppLockProvider')
  return value
}
