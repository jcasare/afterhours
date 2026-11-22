import { View } from 'react-native'
import Animated, { FadeInDown } from 'react-native-reanimated'
import { tokens } from '@afterhours/design-tokens'
import { Screen } from '@/components/Screen'
import { VerifyCampusBanner } from '@/components/VerifyCampusBanner'
import { Text } from '@/components/ui/text'
import { curve } from '@/lib/motion'
import { useSession } from '@/lib/session'

const rise = (i: number) => FadeInDown.duration(tokens.duration.slow).delay(i * 70).easing(curve('enter'))

function greeting(hour = new Date().getHours()) {
  if (hour < 5) return 'Up late'
  if (hour < 12) return 'Morning'
  if (hour < 17) return 'Afternoon'
  return 'Evening'
}

export default function Home() {
  const { me } = useSession()

  return (
    <Screen>
      <Animated.View entering={rise(0)} className="gap-1">
        <Text className="text-muted-foreground font-mono text-xs uppercase tracking-widest">
          {me?.campus?.short_name} · @{me?.username}
        </Text>
        <Text className="text-fg-strong text-4xl font-extrabold tracking-tight">
          {greeting()}, {me?.display_name?.split(' ')[0]}
        </Text>
      </Animated.View>

      <Animated.View entering={rise(1)}>
        <VerifyCampusBanner />
      </Animated.View>

      <Animated.View entering={rise(2)} className="bg-card gap-4 rounded-xl p-5">
        <Text className="text-primary font-mono-medium text-xs uppercase tracking-widest">Daily Drop · coming soon</Text>
        <Text className="text-fg-strong text-2xl font-bold leading-tight tracking-tight">
          One campus question a day. Answer to see what everyone else said.
        </Text>
        <Text className="text-muted-foreground text-sm">The first Drops land with the feed in the next update.</Text>
      </Animated.View>

      <Animated.View entering={rise(3)}>
        <View className="gap-1">
          <Text className="text-fg-strong text-lg font-bold">Your feed is on its way</Text>
          <Text className="text-muted-foreground">Posts from your campus, your clubs and the people you follow.</Text>
        </View>
      </Animated.View>
    </Screen>
  )
}
