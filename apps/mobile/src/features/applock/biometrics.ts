import * as LocalAuthentication from 'expo-local-authentication'
import { Platform } from 'react-native'

export type Biometric = { available: boolean; label: string }

/** What this phone can do, named the way its owner knows it. */
export async function biometricCapability(): Promise<Biometric> {
  const [hardware, enrolled, types] = await Promise.all([
    LocalAuthentication.hasHardwareAsync(),
    LocalAuthentication.isEnrolledAsync(),
    LocalAuthentication.supportedAuthenticationTypesAsync(),
  ])

  const face = types.includes(LocalAuthentication.AuthenticationType.FACIAL_RECOGNITION)
  const label = Platform.OS === 'ios' ? (face ? 'Face ID' : 'Touch ID') : face ? 'face unlock' : 'fingerprint'

  return { available: hardware && enrolled, label }
}

export async function authenticate(reason: string): Promise<boolean> {
  const result = await LocalAuthentication.authenticateAsync({
    promptMessage: reason,
    cancelLabel: 'Use PIN',
    // Our own PIN is the fallback, not the phone passcode, so the lock means the same thing everywhere.
    disableDeviceFallback: true,
  })
  return result.success
}
