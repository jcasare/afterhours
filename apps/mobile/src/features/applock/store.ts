import * as Crypto from 'expo-crypto'
import * as SecureStore from 'expo-secure-store'

export type AppLockSettings = { enabled: boolean; biometrics: boolean; timeoutMs: number }

const SETTINGS = 'applock.settings'
const PIN = 'applock.pin'
const ATTEMPTS = 'applock.attempts'

export const PIN_LENGTH = 4
export const MAX_ATTEMPTS = 5
export const DEFAULT_SETTINGS: AppLockSettings = { enabled: false, biometrics: true, timeoutMs: 60_000 }

export async function loadSettings(): Promise<AppLockSettings> {
  const raw = await SecureStore.getItemAsync(SETTINGS)
  return raw ? { ...DEFAULT_SETTINGS, ...(JSON.parse(raw) as Partial<AppLockSettings>) } : DEFAULT_SETTINGS
}

export async function saveSettings(settings: AppLockSettings) {
  await SecureStore.setItemAsync(SETTINGS, JSON.stringify(settings))
}

/** Only a salted hash is stored, in the Keychain or Keystore. */
export async function setPin(pin: string) {
  const salt = Crypto.randomUUID()
  const hash = await Crypto.digestStringAsync(Crypto.CryptoDigestAlgorithm.SHA256, `${salt}:${pin}`)
  await SecureStore.setItemAsync(PIN, JSON.stringify({ salt, hash }))
  await SecureStore.deleteItemAsync(ATTEMPTS)
}

/** @returns attempts left after this try, or null when the PIN was right */
export async function checkPin(pin: string): Promise<number | null> {
  const raw = await SecureStore.getItemAsync(PIN)
  if (!raw) return 0

  const { salt, hash } = JSON.parse(raw) as { salt: string; hash: string }
  const attempt = await Crypto.digestStringAsync(Crypto.CryptoDigestAlgorithm.SHA256, `${salt}:${pin}`)

  if (attempt === hash) {
    await SecureStore.deleteItemAsync(ATTEMPTS)
    return null
  }

  const used = Number((await SecureStore.getItemAsync(ATTEMPTS)) ?? 0) + 1
  await SecureStore.setItemAsync(ATTEMPTS, String(used))
  return Math.max(0, MAX_ATTEMPTS - used)
}

/** On sign-out, so the next person on this phone starts clean. */
export async function clearAppLock() {
  await Promise.all([SETTINGS, PIN, ATTEMPTS].map((k) => SecureStore.deleteItemAsync(k)))
}
