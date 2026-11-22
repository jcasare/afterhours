import { router } from 'expo-router'
import { Pressable } from 'react-native'
import Animated, { ZoomIn } from 'react-native-reanimated'
import { withUniwind } from 'uniwind'
import type { Href } from 'expo-router'
import type { ComponentType } from 'react'
import { Bell, MessageCircleMore } from '@/components/icons'
import { Text } from '@/components/ui/text'
import { haptics } from '@/lib/haptics'

type Props = { count: number; label: string; href: Href; icon: ComponentType<{ size?: number; strokeWidth?: number; className?: string }> }

/** Round header button with an unread badge. */
function HeaderBadgeButton({ count, label, href, icon }: Props) {
  const Icon = withUniwind(icon)
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={count ? `${label}, ${count} unread` : label}
      hitSlop={8}
      onPress={() => {
        haptics.selection()
        router.push(href)
      }}
      className="bg-card size-12 items-center justify-center rounded-pill active:opacity-80"
    >
      <Icon size={22} strokeWidth={2.25} className="text-fg-strong" />
      {count > 0 ? (
        <Animated.View entering={ZoomIn.springify()} className="bg-primary absolute -right-1 -top-1 min-w-5 items-center rounded-pill px-1.5 py-0.5">
          <Text className="text-primary-foreground text-[11px] font-bold">{count > 99 ? '99+' : count}</Text>
        </Animated.View>
      ) : null}
    </Pressable>
  )
}

export const BellButton = ({ count }: { count: number }) => <HeaderBadgeButton count={count} label="Activity" href="/activity" icon={Bell} />

export const ChatButton = ({ count }: { count: number }) => <HeaderBadgeButton count={count} label="Messages" href="/inbox" icon={MessageCircleMore} />
