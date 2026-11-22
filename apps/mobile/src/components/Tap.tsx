import { Pressable, type GestureResponderEvent, type PressableProps } from 'react-native'
import Animated, { useAnimatedStyle, useReducedMotion, useSharedValue, withSpring, withTiming } from 'react-native-reanimated'
import { haptics } from '@/lib/haptics'

const AnimatedPressable = Animated.createAnimatedComponent(Pressable)

type Props = Omit<PressableProps, 'style'> & {
  className?: string
  style?: PressableProps['style'] extends infer S ? Exclude<S, (...args: never[]) => unknown> : never
  /** Haptic fired on a completed press, so scrolling past never buzzes. */
  feedback?: 'selection' | 'press' | 'none'
  /** How far it sinks while held. Cards sink less than buttons. */
  scaleTo?: number
}

/** Pressable with a springy press-in and a light haptic. Use for every tappable thing. */
export function Tap({ feedback = 'selection', scaleTo = 0.94, onPress, onPressIn, onPressOut, style, disabled, ...props }: Props) {
  const reduce = useReducedMotion()
  const scale = useSharedValue(1)
  const animated = useAnimatedStyle(() => ({ transform: [{ scale: scale.value }] }))

  return (
    <AnimatedPressable
      {...props}
      disabled={disabled}
      unstable_pressDelay={40}
      style={[style, animated]}
      onPressIn={(e: GestureResponderEvent) => {
        if (!reduce && scaleTo < 1) scale.value = withTiming(scaleTo, { duration: 90 })
        onPressIn?.(e)
      }}
      onPressOut={(e: GestureResponderEvent) => {
        scale.value = withSpring(1, { damping: 13, stiffness: 320 })
        onPressOut?.(e)
      }}
      onPress={(e: GestureResponderEvent) => {
        if (feedback !== 'none') haptics[feedback]()
        onPress?.(e)
      }}
    />
  )
}
