import type { ComponentType } from 'react'
import { Pressable } from 'react-native'
import Animated, {
  ReduceMotion,
  useAnimatedStyle,
  useSharedValue,
  withSequence,
  withSpring,
  withTiming,
  ZoomIn,
} from 'react-native-reanimated'
import { withUniwind } from 'uniwind'
import { haptics } from '@/lib/haptics'
import { cn } from '@/lib/utils'

type IconProps = { size?: number; strokeWidth?: number; className?: string }

const SIZES = { sm: { tile: 40, icon: 20 }, md: { tile: 56, icon: 28 }, lg: { tile: 80, icon: 40 } } as const
const TILT = -6

type Props = {
  icon: ComponentType<IconProps>
  size?: keyof typeof SIZES
  tone?: 'primary' | 'highlight' | 'muted'
}

const TONES = {
  primary: { tile: 'bg-primary', icon: 'text-primary-foreground' },
  highlight: { tile: 'bg-highlight', icon: 'text-on-highlight' },
  muted: { tile: 'bg-secondary', icon: 'text-fg-strong' },
} as const

/** A tilted, bold icon tile that springs in and wiggles when tapped. Our stand-in for emoji. */
export function Sticker({ icon, size = 'md', tone = 'primary' }: Props) {
  const { tile, icon: iconSize } = SIZES[size]
  const Icon = withUniwind(icon)
  const rotation = useSharedValue(TILT)

  // Built on the JS thread; the worklet below only reads the shared value.
  const wiggle = () => {
    haptics.selection()
    const step = { duration: 70, reduceMotion: ReduceMotion.System }
    rotation.value = withSequence(
      withTiming(TILT + 12, step),
      withTiming(TILT - 10, step),
      withTiming(TILT + 6, step),
      withSpring(TILT, { damping: 8, reduceMotion: ReduceMotion.System }),
    )
  }

  const style = useAnimatedStyle(() => ({ transform: [{ rotate: `${rotation.value}deg` }] }))

  return (
    <Pressable onPress={wiggle} accessibilityElementsHidden importantForAccessibility="no-hide-descendants">
      <Animated.View
        entering={ZoomIn.springify().damping(10)}
        className={cn('items-center justify-center rounded-lg', TONES[tone].tile)}
        style={[{ width: tile, height: tile }, style]}
      >
        <Icon size={iconSize} strokeWidth={2.5} className={TONES[tone].icon} />
      </Animated.View>
    </Pressable>
  )
}
