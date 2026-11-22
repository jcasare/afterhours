import { router } from 'expo-router'
import { Pressable } from 'react-native'
import Animated, { ZoomIn } from 'react-native-reanimated'
import { withUniwind } from 'uniwind'
import { Bell } from '@/components/icons'
import { Text } from '@/components/ui/text'
import { haptics } from '@/lib/haptics'

const BellIcon = withUniwind(Bell)

export function BellButton({ count }: { count: number }) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={count ? `Activity, ${count} unread` : 'Activity'}
      hitSlop={8}
      onPress={() => {
        haptics.selection()
        router.push('/activity')
      }}
      className="bg-card size-12 items-center justify-center rounded-pill active:opacity-80"
    >
      <BellIcon size={22} strokeWidth={2.25} className="text-fg-strong" />
      {count > 0 ? (
        <Animated.View entering={ZoomIn.springify()} className="bg-primary absolute -right-1 -top-1 min-w-5 items-center rounded-pill px-1.5 py-0.5">
          <Text className="text-primary-foreground text-[11px] font-bold">{count > 99 ? '99+' : count}</Text>
        </Animated.View>
      ) : null}
    </Pressable>
  )
}
