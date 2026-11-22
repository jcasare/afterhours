import { forwardRef, useImperativeHandle } from 'react'
import { Pressable, View } from 'react-native'
import Animated, { ReduceMotion, useAnimatedStyle, useSharedValue, withSequence, withTiming } from 'react-native-reanimated'
import { withUniwind } from 'uniwind'
import { Fingerprint } from '@/components/icons'
import { Text } from '@/components/ui/text'
import { haptics } from '@/lib/haptics'
import { cn } from '@/lib/utils'
import { PIN_LENGTH } from './store'

const FingerprintIcon = withUniwind(Fingerprint)
const KEYS = ['1', '2', '3', '4', '5', '6', '7', '8', '9', 'bio', '0', 'del'] as const

export type PinPadHandle = { shake: () => void }

type Props = {
  value: string
  onChange: (value: string) => void
  onBiometric?: () => void
  disabled?: boolean
}

/** Numeric keypad with PIN dots. Shakes on a wrong PIN. */
export const PinPad = forwardRef<PinPadHandle, Props>(function PinPad({ value, onChange, onBiometric, disabled }, ref) {
  const offset = useSharedValue(0)

  useImperativeHandle(ref, () => ({
    shake: () => {
      haptics.warning()
      const step = { duration: 50, reduceMotion: ReduceMotion.System }
      offset.value = withSequence(withTiming(-12, step), withTiming(12, step), withTiming(-8, step), withTiming(8, step), withTiming(0, step))
    },
  }))

  const dots = useAnimatedStyle(() => ({ transform: [{ translateX: offset.value }] }))

  const press = (key: (typeof KEYS)[number]) => {
    if (disabled) return
    if (key === 'bio') return onBiometric?.()
    haptics.selection()
    if (key === 'del') return onChange(value.slice(0, -1))
    if (value.length < PIN_LENGTH) onChange(value + key)
  }

  return (
    <View className="items-center gap-10">
      <Animated.View style={dots} className="flex-row gap-5" accessibilityLabel={`${value.length} of ${PIN_LENGTH} digits entered`}>
        {Array.from({ length: PIN_LENGTH }, (_, i) => (
          <View key={i} className={cn('size-4 rounded-pill', i < value.length ? 'bg-primary' : 'border-line-accented border-2')} />
        ))}
      </Animated.View>

      <View className="w-72 flex-row flex-wrap justify-between gap-y-4">
        {KEYS.map((key) =>
          key === 'bio' && !onBiometric ? (
            <View key={key} className="size-20" />
          ) : (
            <Pressable
              key={key}
              accessibilityRole="button"
              accessibilityLabel={key === 'bio' ? 'Unlock with biometrics' : key === 'del' ? 'Delete' : key}
              onPress={() => press(key)}
              className="active:bg-accent size-20 items-center justify-center rounded-pill"
            >
              {key === 'bio' ? (
                <FingerprintIcon size={30} className="text-primary" />
              ) : (
                <Text className={cn('text-fg-strong', key === 'del' ? 'text-base font-semibold' : 'font-mono-medium text-3xl')}>
                  {key === 'del' ? 'Delete' : key}
                </Text>
              )}
            </Pressable>
          ),
        )}
      </View>
    </View>
  )
})
