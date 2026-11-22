import { FlashList } from '@shopify/flash-list'
import { router, type Href } from 'expo-router'
import { useEffect, useMemo, useState } from 'react'
import { RefreshControl, View } from 'react-native'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { withUniwind } from 'uniwind'
import type { Schemas } from '@afterhours/api-client'
import { Avatar } from '@/components/Avatar'
import { AnonAvatar } from '@/features/feed/Anon'
import { BellRing, X } from '@/components/icons'
import { Loader, Skeleton } from '@/components/Loader'
import { Sticker } from '@/components/Sticker'
import { Button } from '@/components/ui/button'
import { Tap } from '@/components/Tap'
import { Text } from '@/components/ui/text'
import { useActivity, useMarkRead } from '@/features/notifications/api'
import { askForPush, pushStatus, type PushStatus } from '@/features/notifications/push'
import { errorMessage } from '@/lib/api'
import { haptics } from '@/lib/haptics'
import { timeAgo } from '@/lib/time'
import { cn } from '@/lib/utils'
import { usePullToRefresh } from '@/lib/usePullToRefresh'

const CloseIcon = withUniwind(X)
const EMOJI: Record<Schemas['Activity']['type'], string> = { reaction: '🔥', comment: '💬', reply: '↩️', follow: '👋', mention: '📣' }

export default function Activity() {
  const insets = useSafeAreaInsets()
  const activity = useActivity()
  const pull = usePullToRefresh(activity.refetch)
  const { mutate: markRead } = useMarkRead()
  const items = useMemo(() => activity.data?.pages.flatMap((p) => p.data) ?? [], [activity.data])
  const [push, setPush] = useState<PushStatus | null>(null)

  useEffect(() => {
    void pushStatus().then(setPush)
  }, [])

  // Give the unread dots a moment to be seen before clearing them.
  useEffect(() => {
    const id = setTimeout(() => markRead(), 1500)
    return () => clearTimeout(id)
  }, [markRead])

  return (
    <View className="bg-background flex-1">
      <View style={{ paddingTop: insets.top + 4 }} className="flex-row items-center justify-between px-3">
        <View className="flex-row items-center gap-1">
          <Tap accessibilityLabel="Back" hitSlop={12} onPress={() => router.back()} className="size-11 items-center justify-center">
            <CloseIcon size={24} className="text-fg" />
          </Tap>
          <Text className="text-fg-strong text-lg font-bold">Activity</Text>
        </View>
        <Button size="sm" variant="ghost" onPress={() => router.push('/notification-settings')}>
          <Text>Settings</Text>
        </Button>
      </View>

      <FlashList
        data={items}
        keyExtractor={(item) => String(item.id)}
        onEndReached={() => activity.hasNextPage && activity.fetchNextPage()}
        refreshControl={<RefreshControl refreshing={pull.refreshing} onRefresh={() => void pull.onRefresh()} />}
        contentContainerStyle={{ paddingBottom: insets.bottom + 24 }}
        ListHeaderComponent={
          push === 'undetermined' ? (
            <View className="bg-card mx-5 my-3 flex-row items-center gap-4 rounded-xl p-4">
              <Sticker icon={BellRing} size="sm" />
              <View className="flex-1 gap-0.5">
                <Text className="text-fg-strong font-bold">Don't miss the tea</Text>
                <Text className="text-muted-foreground text-sm">Get a ping for replies, reactions and new followers. Never at 2am.</Text>
              </View>
              <Button
                size="sm"
                onPress={async () => {
                  haptics.selection()
                  setPush(await askForPush())
                }}
              >
                <Text>Turn on</Text>
              </Button>
            </View>
          ) : null
        }
        renderItem={({ item }) => <ActivityRow item={item} />}
        ListEmptyComponent={
          activity.isPending ? (
            <View className="gap-5 px-5 py-4">
              {[0, 1, 2].map((i) => (
                <View key={i} className="flex-row items-center gap-3">
                  <Skeleton className="size-11 rounded-pill" />
                  <Skeleton className="h-4 flex-1" />
                </View>
              ))}
            </View>
          ) : activity.isError ? (
            <Text className="text-muted-foreground px-8 py-12 text-center">{errorMessage(activity.error)}</Text>
          ) : (
            <View className="items-center gap-2 px-8 py-16">
              <Text className="text-fg-strong text-xl font-bold">Nothing yet</Text>
              <Text className="text-muted-foreground text-center">Post something and the reactions land here.</Text>
            </View>
          )
        }
        ListFooterComponent={activity.isFetchingNextPage ? <Loader /> : null}
      />
    </View>
  )
}

function ActivityRow({ item }: { item: Schemas['Activity'] }) {
  const [first, second] = item.actors

  return (
    <Tap onPress={() => router.push(item.url as Href)} className={cn('active:bg-accent flex-row items-center gap-3 px-5 py-3', !item.read && 'bg-primary/5')}>
      <View className="h-11 w-14">
        {item.is_anonymous ? (
          // The sentence starts with the alias ("Anonymous Fox replied…"), which picks the emoji.
          <AnonAvatar name={item.text.split(' ').slice(0, 2).join(' ')} />
        ) : first ? (
          <Avatar url={first.avatar_url} name={first.display_name} />
        ) : null}
        {second ? (
          <View className="border-background absolute left-5 top-1 rounded-pill border-2">
            <Avatar url={second.avatar_url} name={second.display_name} size="sm" />
          </View>
        ) : null}
      </View>
      <View className="flex-1 gap-0.5">
        <Text className="text-fg text-comment" numberOfLines={2}>
          <Text className="text-fg-strong text-comment font-semibold">{item.text}</Text> {EMOJI[item.type]}
        </Text>
        <Text className="text-muted-foreground text-meta">{timeAgo(item.updated_at)}</Text>
      </View>
      {!item.read ? <View className="bg-primary size-2.5 rounded-pill" accessibilityLabel="Unread" /> : null}
    </Tap>
  )
}
