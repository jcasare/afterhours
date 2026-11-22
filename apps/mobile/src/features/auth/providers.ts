import Constants, { ExecutionEnvironment } from 'expo-constants'
import { Platform } from 'react-native'

/** Expo Go signs tokens for its own app ID, which our API rightly rejects. */
export const providerSignInAvailable = Constants.executionEnvironment !== ExecutionEnvironment.StoreClient

export const appleSignInSupported = Platform.OS === 'ios'

export type ProviderCredential = { idToken: string; nonce?: string; fullName?: string }

/** Native modules load lazily so Expo Go never touches them. Resolves null if the user cancels. */
export async function appleCredential(): Promise<ProviderCredential | null> {
  const Apple = await import('expo-apple-authentication')
  const Crypto = await import('expo-crypto')

  // Apple embeds the SHA-256 of this nonce in the token; the API checks it to stop replays.
  const nonce = Crypto.randomUUID()
  const hashed = await Crypto.digestStringAsync(Crypto.CryptoDigestAlgorithm.SHA256, nonce)

  try {
    const credential = await Apple.signInAsync({
      requestedScopes: [Apple.AppleAuthenticationScope.FULL_NAME, Apple.AppleAuthenticationScope.EMAIL],
      nonce: hashed,
    })
    if (!credential.identityToken) return null

    const fullName = [credential.fullName?.givenName, credential.fullName?.familyName].filter(Boolean).join(' ')
    return { idToken: credential.identityToken, nonce, fullName: fullName || undefined }
  } catch (error) {
    if ((error as { code?: string }).code === 'ERR_REQUEST_CANCELED') return null
    throw error
  }
}

export async function googleCredential(): Promise<ProviderCredential | null> {
  const { GoogleSignin } = await import('@react-native-google-signin/google-signin')

  GoogleSignin.configure({
    webClientId: process.env.EXPO_PUBLIC_GOOGLE_WEB_CLIENT_ID,
    iosClientId: process.env.EXPO_PUBLIC_GOOGLE_IOS_CLIENT_ID,
  })
  await GoogleSignin.hasPlayServices()
  const result = await GoogleSignin.signIn()

  return result.type === 'success' && result.data.idToken ? { idToken: result.data.idToken } : null
}
