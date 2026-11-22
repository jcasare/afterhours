import { router } from 'expo-router'
import { useState } from 'react'
import { View } from 'react-native'
import { Uniwind, useUniwind } from 'uniwind'
import { Screen } from '@/components/Screen'
import { VerifyCampusBanner } from '@/components/VerifyCampusBanner'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Text } from '@/components/ui/text'
import { INTERESTS } from '@/features/interests'
import { useSession } from '@/lib/session'

export default function Profile() {
  const { me, signOut } = useSession()
  const { theme } = useUniwind()
  const [signingOut, setSigningOut] = useState(false)
  if (!me) return null

  const initial = (me.display_name ?? me.username ?? '?').charAt(0).toUpperCase()
  const vibes = INTERESTS.filter((i) => me.profile.interests.includes(i.value))

  return (
    <Screen
      footer={
        <Button
          variant="outline"
          loading={signingOut}
          onPress={() => {
            setSigningOut(true)
            void signOut()
          }}
        >
          <Text>Sign out</Text>
        </Button>
      }
    >
      <View className="flex-row items-center gap-4">
        <View className="bg-primary size-20 items-center justify-center rounded-pill">
          <Text className="text-primary-foreground text-3xl font-extrabold">{initial}</Text>
        </View>
        <View className="flex-1 gap-1">
          <Text className="text-fg-strong text-2xl font-bold">{me.display_name}</Text>
          <Text className="text-muted-foreground">@{me.username}</Text>
          <View className="flex-row gap-2">
            <Badge variant="secondary">
              <Text>{me.campus?.short_name}</Text>
            </Badge>
            {me.is_campus_verified ? (
              <Badge>
                <Text>Verified student</Text>
              </Badge>
            ) : null}
          </View>
        </View>
      </View>

      <VerifyCampusBanner />

      {vibes.length ? (
        <View className="gap-2">
          <Text className="text-muted-foreground text-sm font-medium">Vibes</Text>
          <Text className="text-fg">{vibes.map((v) => v.label).join('   ')}</Text>
        </View>
      ) : null}

      <View className="gap-2">
        <Button variant="ghost" className="justify-start px-0" onPress={() => Uniwind.setTheme(theme === 'dark' ? 'light' : 'dark')}>
          <Text>{theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'}</Text>
        </Button>
        {__DEV__ ? (
          <Button variant="ghost" className="justify-start px-0" onPress={() => router.push('/design')}>
            <Text>Design system preview</Text>
          </Button>
        ) : null}
      </View>
    </Screen>
  )
}
