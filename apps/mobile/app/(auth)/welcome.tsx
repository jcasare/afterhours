import { router } from 'expo-router'
import { View } from 'react-native'
import Animated, { FadeInDown } from 'react-native-reanimated'
import { tokens } from '@afterhours/design-tokens'
import { Screen } from '@/components/Screen'
import { Button } from '@/components/ui/button'
import { Text } from '@/components/ui/text'
import { useAppName } from '@/features/meta'
import { curve } from '@/lib/motion'

const rise = (i: number) => FadeInDown.duration(tokens.duration.slow).delay(120 + i * 80).easing(curve('enter'))

export default function Welcome() {
  const name = useAppName()

  return (
    <Screen
      className="justify-end pb-6"
      footer={
        <>
          <Button size="lg" onPress={() => router.push('/sign-in')}>
            <Text>Get started</Text>
          </Button>
          <Button size="lg" variant="ghost" onPress={() => router.push({ pathname: '/sign-in', params: { mode: 'username' } })}>
            <Text>I have a username</Text>
          </Button>
        </>
      }
    >
      <View className="gap-4">
        <Animated.Text entering={rise(0)} className="text-primary font-mono-medium text-sm uppercase tracking-widest">
          {name}
        </Animated.Text>
        <Animated.Text entering={rise(1)} className="text-fg-strong text-display font-extrabold tracking-tight">
          Your campus,{'\n'}after hours.
        </Animated.Text>
        <Animated.Text entering={rise(2)} className="text-muted-foreground text-lg">
          Clubs, events, the next bus and everyone you should know. Starting at KNUST.
        </Animated.Text>
      </View>
    </Screen>
  )
}
