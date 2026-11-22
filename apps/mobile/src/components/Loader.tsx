import { useEffect } from 'react'
import { View, type StyleProp, type ViewStyle } from 'react-native'
import Animated, {
  ReduceMotion,
  useAnimatedStyle,
  useSharedValue,
  withDelay,
  withRepeat,
  withSequence,
  withTiming,
} from 'react-native-reanimated'
import { curve } from '@/lib/motion'
import { cn } from '@/lib/utils'

const SIZES = { sm: 6, md: 8, lg: 12 } as const
const STAGGER_MS = 120
const BEAT_MS = 320

type Props = {
  size?: keyof typeof SIZES
  /** Background class for the dots, e.g. bg-primary-foreground inside a solid button. */
  dotClassName?: string
  label?: string
}

/** Signature loader: three dots rising in a wave, like someone typing. Holds still under reduced motion. */
export function Loader({ size = 'md', dotClassName = 'bg-primary', label = 'Loading' }: Props) {
  const dot = SIZES[size]

  return (
    <View
      accessibilityRole="progressbar"
      accessibilityLabel={label}
      accessibilityState={{ busy: true }}
      className="flex-row items-center justify-center"
      style={{ gap: dot * 0.75, height: dot * 3 }}
    >
      {[0, 1, 2].map((i) => (
        <Dot key={i} index={i} size={dot} className={dotClassName} />
      ))}
    </View>
  )
}

function Dot({ index, size, className }: { index: number; size: number; className: string }) {
  const progress = useSharedValue(0)

  useEffect(() => {
    const beat = { duration: BEAT_MS, easing: curve('standard'), reduceMotion: ReduceMotion.System }
    progress.value = withDelay(
      index * STAGGER_MS,
      withRepeat(withSequence(withTiming(1, beat), withTiming(0, beat), withTiming(0, { duration: STAGGER_MS * 2 })), -1),
    )
  }, [index, progress])

  const style = useAnimatedStyle(() => ({
    opacity: 0.35 + progress.value * 0.65,
    transform: [{ translateY: -progress.value * size * 0.9 }, { scale: 1 + progress.value * 0.25 }],
  }))

  return <Animated.View className={cn('rounded-pill', className)} style={[{ width: size, height: size }, style]} />
}

/** Placeholder shape for content that is loading. Pulses gently; static under reduced motion. */
export function Skeleton({ className, style }: { className?: string; style?: StyleProp<ViewStyle> }) {
  const pulse = useSharedValue(0)

  useEffect(() => {
    pulse.value = withRepeat(
      withTiming(1, { duration: 900, easing: curve('standard'), reduceMotion: ReduceMotion.System }),
      -1,
      true,
    )
  }, [pulse])

  const pulseStyle = useAnimatedStyle(() => ({ opacity: 0.45 + pulse.value * 0.35 }))

  return <Animated.View accessibilityElementsHidden className={cn('bg-muted rounded-md', className)} style={[style, pulseStyle]} />
}
