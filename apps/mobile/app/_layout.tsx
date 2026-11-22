import '../global.css'

// Per-weight imports keep unused faces out of the bundle.
import { BricolageGrotesque_400Regular } from '@expo-google-fonts/bricolage-grotesque/400Regular'
import { BricolageGrotesque_500Medium } from '@expo-google-fonts/bricolage-grotesque/500Medium'
import { BricolageGrotesque_600SemiBold } from '@expo-google-fonts/bricolage-grotesque/600SemiBold'
import { BricolageGrotesque_700Bold } from '@expo-google-fonts/bricolage-grotesque/700Bold'
import { BricolageGrotesque_800ExtraBold } from '@expo-google-fonts/bricolage-grotesque/800ExtraBold'
import { GeistMono_400Regular } from '@expo-google-fonts/geist-mono/400Regular'
import { GeistMono_500Medium } from '@expo-google-fonts/geist-mono/500Medium'
import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { useFonts } from 'expo-font'
import { Stack, useRouter, useSegments } from 'expo-router'
import * as SplashScreen from 'expo-splash-screen'
import { StatusBar } from 'expo-status-bar'
import { useEffect, useState } from 'react'
import { SafeAreaProvider } from 'react-native-safe-area-context'
import { useUniwind } from 'uniwind'
import { AppLockProvider } from '@/features/applock/AppLockProvider'
import { PushBridge } from '@/features/notifications/PushBridge'
import { RealtimeBridge } from '@/features/realtime/RealtimeBridge'
import { SessionProvider, useSession } from '@/lib/session'

SplashScreen.preventAutoHideAsync()

export default function RootLayout() {
  const [queryClient] = useState(() => new QueryClient({ defaultOptions: { queries: { staleTime: 30_000 } } }))
  const [fontsLoaded, fontError] = useFonts({
    BricolageGrotesque_400Regular,
    BricolageGrotesque_500Medium,
    BricolageGrotesque_600SemiBold,
    BricolageGrotesque_700Bold,
    BricolageGrotesque_800ExtraBold,
    GeistMono_400Regular,
    GeistMono_500Medium,
  })

  if (!fontsLoaded && !fontError) return null

  return (
    <SafeAreaProvider>
      <QueryClientProvider client={queryClient}>
        <SessionProvider>
          <AppLockProvider>
            <Navigator />
            <PushBridge />
            <RealtimeBridge />
          </AppLockProvider>
        </SessionProvider>
      </QueryClientProvider>
    </SafeAreaProvider>
  )
}

function Navigator() {
  const { status, me } = useSession()
  const { theme } = useUniwind()
  const router = useRouter()
  const segments = useSegments()
  const ready = status !== 'loading'
  const signedIn = status === 'signed-in'
  const onboarding = signedIn && Boolean(me?.needs_onboarding)

  useEffect(() => {
    if (ready) SplashScreen.hideAsync()
  }, [ready])

  // Guards hide screens; this moves the user to the start of the area they now belong in.
  useEffect(() => {
    if (!ready) return
    const area = segments[0]

    if (!signedIn && area !== '(auth)') router.replace('/welcome')
    else if (onboarding && area !== '(onboarding)') router.replace('/campus')
    else if (signedIn && !onboarding && (area === '(auth)' || area === '(onboarding)')) router.replace('/')
  }, [ready, signedIn, onboarding, segments, router])

  if (!ready) return null

  return (
    <>
      <Stack screenOptions={{ headerShown: false, animation: 'fade' }}>
        <Stack.Screen name="+not-found" />
        <Stack.Protected guard={!signedIn}>
          <Stack.Screen name="(auth)" />
        </Stack.Protected>
        <Stack.Protected guard={onboarding}>
          <Stack.Screen name="(onboarding)" />
        </Stack.Protected>
        <Stack.Protected guard={signedIn && !onboarding}>
          <Stack.Screen name="(tabs)" />
          <Stack.Screen name="verify-campus" options={{ presentation: 'modal', animation: 'slide_from_bottom' }} />
          <Stack.Screen name="compose" options={{ presentation: 'fullScreenModal', animation: 'slide_from_bottom' }} />
          <Stack.Screen name="post/[id]" options={{ animation: 'slide_from_right' }} />
          <Stack.Screen name="u/[username]/index" options={{ animation: 'slide_from_right' }} />
          <Stack.Screen name="u/[username]/connections" options={{ animation: 'slide_from_right' }} />
          <Stack.Screen name="edit-profile" options={{ presentation: 'modal', animation: 'slide_from_bottom' }} />
          <Stack.Screen name="security" options={{ presentation: 'modal', animation: 'slide_from_bottom' }} />
          <Stack.Screen name="activity" options={{ animation: 'slide_from_right' }} />
          <Stack.Screen name="inbox" options={{ animation: 'slide_from_right' }} />
          <Stack.Screen name="tag/[tag]" options={{ animation: 'slide_from_right' }} />
          <Stack.Screen name="chat/[id]" options={{ animation: 'slide_from_right' }} />
          <Stack.Screen name="notification-settings" options={{ presentation: 'modal', animation: 'slide_from_bottom' }} />
          <Stack.Screen name="design" />
        </Stack.Protected>
      </Stack>
      <StatusBar style={theme === 'dark' ? 'light' : 'dark'} />
    </>
  )
}
