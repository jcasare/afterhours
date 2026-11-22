import { tokens } from '@afterhours/design-tokens'
import { Easing, ReduceMotion, type WithTimingConfig } from 'react-native-reanimated'

type Speed = keyof typeof tokens.duration
type Curve = keyof typeof tokens.easing

export function curve(name: Curve) {
  const [x1, y1, x2, y2] = tokens.easing[name]
  return Easing.bezier(x1, y1, x2, y2)
}

/** Timing config shared by every animation, so motion matches web and honours reduced motion. */
export function timing(speed: Speed = 'base', name: Curve = 'standard'): WithTimingConfig {
  return { duration: tokens.duration[speed], easing: curve(name), reduceMotion: ReduceMotion.System }
}
