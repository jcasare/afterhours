import * as Crypto from 'expo-crypto'
import * as Device from 'expo-device'
import * as SecureStore from 'expo-secure-store'

export const deviceName = Device.deviceName ?? Device.modelName ?? 'Phone'

const KEY = 'device.id'
let cached: string | null = null

/** A random id created once per install. Lets the API remember trusted devices without fingerprinting. */
export async function deviceId(): Promise<string> {
  if (cached) return cached
  cached = (await SecureStore.getItemAsync(KEY)) ?? Crypto.randomUUID()
  await SecureStore.setItemAsync(KEY, cached)
  return cached
}
