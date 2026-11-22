import type { PropsWithChildren } from 'react'
import { Modal, Pressable, View } from 'react-native'
import Animated, { FadeIn, SlideInDown } from 'react-native-reanimated'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { tokens } from '@afterhours/design-tokens'
import { Text } from '@/components/ui/text'
import { haptics } from '@/lib/haptics'
import { curve } from '@/lib/motion'
import { cn } from '@/lib/utils'

type Props = PropsWithChildren<{ open: boolean; onClose: () => void; title?: string }>

/** Bottom sheet for short choices. Tapping outside or Android back closes it. */
export function Sheet({ open, onClose, title, children }: Props) {
  const insets = useSafeAreaInsets()

  return (
    <Modal visible={open} transparent animationType="none" onRequestClose={onClose} statusBarTranslucent>
      <Animated.View entering={FadeIn.duration(tokens.duration.fast)} className="flex-1 justify-end bg-black/50">
        <Pressable className="flex-1" accessibilityLabel="Close" onPress={onClose} />
        <Animated.View
          entering={SlideInDown.duration(tokens.duration.base).easing(curve('enter'))}
          className="bg-popover gap-1 rounded-t-xl px-3 pt-3"
          style={{ paddingBottom: insets.bottom + 12 }}
        >
          <View className="bg-muted-foreground/30 mb-2 h-1 w-10 self-center rounded-pill" />
          {title ? <Text className="text-muted-foreground px-3 pb-2 text-sm font-medium">{title}</Text> : null}
          {children}
        </Animated.View>
      </Animated.View>
    </Modal>
  )
}

export function SheetItem({ label, onPress, destructive }: { label: string; onPress: () => void; destructive?: boolean }) {
  return (
    <Pressable
      accessibilityRole="button"
      onPress={() => {
        haptics.selection()
        onPress()
      }}
      className="active:bg-accent h-14 justify-center rounded-md px-3"
    >
      <Text className={cn('text-base font-semibold', destructive ? 'text-destructive' : 'text-fg-strong')}>{label}</Text>
    </Pressable>
  )
}
