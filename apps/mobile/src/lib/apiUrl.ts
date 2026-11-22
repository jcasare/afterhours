import Constants from 'expo-constants'

const API_PORT = 8000

/**
 * EXPO_PUBLIC_API_URL wins when set. "auto" (dev only) reuses the host Metro is served from,
 * which works for the iOS simulator, the Android emulator and phones on the same Wi-Fi.
 */
export function resolveApiUrl(): string {
  const configured = process.env.EXPO_PUBLIC_API_URL
  if (configured && configured !== 'auto') {
    if (!__DEV__ && !configured.startsWith('https://')) throw new Error('Release builds must use an https:// API URL')
    return configured
  }

  const host = Constants.expoConfig?.hostUri?.split(':')[0]
  if (__DEV__ && host) return `http://${host}:${API_PORT}/api/v1`

  throw new Error('EXPO_PUBLIC_API_URL must be set for release builds')
}
