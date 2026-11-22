import { Pressable } from 'react-native'
import Animated, { ZoomIn } from 'react-native-reanimated'
import { withUniwind } from 'uniwind'
import { Plus } from '@/components/icons'
import { haptics } from '@/lib/haptics'

const PlusIcon = withUniwind(Plus)

export function Fab({ onPress, label }: { onPress: () => void; label: string }) {
  return (
    <Animated.View entering={ZoomIn.delay(300).springify()} className="absolute bottom-5 right-5">
      <Pressable
        accessibilityRole="button"
        accessibilityLabel={label}
        onPressIn={() => haptics.press()}
        onPress={onPress}
        className="bg-primary size-16 items-center justify-center rounded-pill active:opacity-90"
      >
        <PlusIcon size={28} strokeWidth={2.5} className="text-primary-foreground" />
      </Pressable>
    </Animated.View>
  )
}
