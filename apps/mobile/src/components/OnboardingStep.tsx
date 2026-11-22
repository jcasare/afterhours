import { usePathname } from 'expo-router'
import { useEffect, type PropsWithChildren, type ReactNode } from 'react'
import { Pressable, View } from 'react-native'
import Animated, { useAnimatedStyle, useSharedValue, withTiming } from 'react-native-reanimated'
import { Screen } from '@/components/Screen'
import { Text } from '@/components/ui/text'
import { timing } from '@/lib/motion'
import { useSession } from '@/lib/session'

export const ONBOARDING_STEPS = ['/campus', '/name', '/vibes', '/handle'] as const

type Props = PropsWithChildren<{ title: string; subtitle?: string; footer?: ReactNode }>

/** One question per screen with a thin progress bar. */
export function OnboardingStep({ title, subtitle, footer, children }: Props) {
  const pathname = usePathname()
  const { signOut } = useSession()
  const index = Math.max(0, ONBOARDING_STEPS.indexOf(pathname as (typeof ONBOARDING_STEPS)[number]))
  const progress = (index + 1) / ONBOARDING_STEPS.length

  // Each step is its own screen: start where the previous step left off, then fill to this one.
  const fill = useSharedValue(index / ONBOARDING_STEPS.length)
  useEffect(() => {
    fill.value = withTiming(progress, timing('slow', 'standard'))
  }, [fill, progress])
  // Worklet: only shared values and plain numbers inside, no JS helpers.
  const bar = useAnimatedStyle(() => ({ width: `${fill.value * 100}%` }))

  return (
    <Screen footer={footer}>
      <View className="flex-row items-center gap-4">
        <View className="bg-muted h-1 flex-1 overflow-hidden rounded-pill" accessibilityLabel={`Step ${index + 1} of ${ONBOARDING_STEPS.length}`}>
          <Animated.View className="bg-primary h-full rounded-pill" style={bar} />
        </View>
        <Pressable accessibilityRole="button" hitSlop={12} onPress={() => void signOut()}>
          <Text className="text-muted-foreground text-sm font-semibold">Sign out</Text>
        </Pressable>
      </View>
      <View className="gap-2">
        <Text className="text-fg-strong text-title font-extrabold tracking-tight">{title}</Text>
        {subtitle ? <Text className="text-muted-foreground text-base">{subtitle}</Text> : null}
      </View>
      {children}
    </Screen>
  )
}
