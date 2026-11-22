import { router, usePathname } from 'expo-router'
import { useEffect, useState } from 'react'
import { View } from 'react-native'
import Animated, { FadeInDown } from 'react-native-reanimated'
import { tokens } from '@afterhours/design-tokens'
import { Screen } from '@/components/Screen'
import { Button } from '@/components/ui/button'
import { Text } from '@/components/ui/text'
import { useHomeRoute } from '@/lib/home'
import { curve } from '@/lib/motion'

const REDIRECT_AFTER_S = 4

/** Any unknown link lands here, then moves on to wherever the user belongs. */
export default function NotFound() {
  const home = useHomeRoute()
  const pathname = usePathname()
  const [left, setLeft] = useState(REDIRECT_AFTER_S)

  useEffect(() => {
    if (left <= 0) {
      router.replace(home)
      return
    }
    const id = setTimeout(() => setLeft((s) => s - 1), 1000)
    return () => clearTimeout(id)
  }, [left, home])

  return (
    <Screen
      className="justify-center"
      footer={
        <Button size="lg" onPress={() => router.replace(home)}>
          <Text>{home === '/' ? 'Take me home' : 'Continue'}</Text>
        </Button>
      }
    >
      <Animated.View entering={FadeInDown.duration(tokens.duration.slow).easing(curve('enter'))} className="gap-3">
        <Text className="text-5xl">🫠</Text>
        <Text className="text-fg-strong text-title font-extrabold tracking-tight">Nothing here.</Text>
        <Text className="text-muted-foreground text-lg">
          That link went nowhere. Taking you back in {left}s.
        </Text>
        <View className="bg-muted self-start rounded-md px-3 py-1.5">
          <Text className="text-fg-dimmed font-mono text-xs" numberOfLines={1}>
            {pathname}
          </Text>
        </View>
      </Animated.View>
    </Screen>
  )
}
