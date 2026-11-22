import { FlashList } from '@shopify/flash-list'
import { router } from 'expo-router'
import { useMemo, useState } from 'react'
import { RefreshControl, View } from 'react-native'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { withUniwind } from 'uniwind'
import { Avatar } from '@/components/Avatar'
import { BellOff, MessageCircleMore, X } from '@/components/icons'
import { Loader, Skeleton } from '@/components/Loader'
import { Segmented } from '@/components/Segmented'
import { Sticker } from '@/components/Sticker'
import { Tap } from '@/components/Tap'
import { Text } from '@/components/ui/text'
import { useInbox, useUnreadChats, type Conversation } from '@/features/messaging/api'
import { timeAgo } from '@/lib/time'
import { cn } from '@/lib/utils'
import { usePullToRefresh } from '@/lib/usePullToRefresh'

const CloseIcon = withUniwind(X)
const MutedIcon = withUniwind(BellOff)

export default function Inbox() {
  const insets = useSafeAreaInsets()
  const [tab, setTab] = useState<'active' | 'requested'>('active')
  const inbox = useInbox(tab)
  const pull = usePullToRefresh(inbox.refetch)
  const unread = useUnreadChats()
  const items = useMemo(() => inbox.data?.pages.flatMap((p) => p.data) ?? [], [inbox.data])
  const requests = unread.data?.requests ?? 0

  return (
    <View className="bg-background flex-1">
      <View style={{ paddingTop: insets.top + 4 }} className="gap-3 px-5 pb-3">
        <View className="-ml-2 flex-row items-center gap-1">
          <Tap accessibilityLabel="Back" hitSlop={12} onPress={() => router.back()} className="size-11 items-center justify-center">
            <CloseIcon size={24} className="text-fg" />
          </Tap>
          <Text className="text-fg-strong text-lg font-bold">Messages</Text>
        </View>
        <Segmented
          options={[
            { value: 'active', label: 'Chats' },
            { value: 'requested', label: requests ? `Requests · ${requests}` : 'Requests' },
          ]}
          value={tab}
          onChange={setTab}
        />
      </View>

      <FlashList
        data={items}
        keyExtractor={(c) => c.id}
        // At the top, a chat that just got a message slides in above instead of landing off-screen.
        maintainVisibleContentPosition={{ autoscrollToTopThreshold: 80 }}
        renderItem={({ item }) => <Row conversation={item} />}
        onEndReached={() => inbox.hasNextPage && inbox.fetchNextPage()}
        refreshControl={<RefreshControl refreshing={pull.refreshing} onRefresh={() => void pull.onRefresh()} />}
        contentContainerStyle={{ paddingBottom: insets.bottom + 24 }}
        ListEmptyComponent={
          inbox.isPending ? (
            <View className="gap-5 px-5 py-2">
              {[0, 1, 2].map((i) => (
                <View key={i} className="flex-row items-center gap-3">
                  <Skeleton className="size-12 rounded-pill" />
                  <View className="flex-1 gap-2">
                    <Skeleton className="h-3.5 w-32" />
                    <Skeleton className="h-3 w-48" />
                  </View>
                </View>
              ))}
            </View>
          ) : (
            <View className="items-center gap-3 px-8 py-16">
              <Sticker icon={MessageCircleMore} />
              <Text className="text-fg-strong mt-2 text-xl font-bold">{tab === 'active' ? 'No chats yet' : 'No requests'}</Text>
              <Text className="text-muted-foreground text-center">
                {tab === 'active' ? 'Tap Message on anyone’s profile to slide into their DMs.' : 'Messages from people outside your circle land here first.'}
              </Text>
            </View>
          )
        }
        ListFooterComponent={inbox.isFetchingNextPage ? <Loader /> : null}
      />
    </View>
  )
}

function Row({ conversation: c }: { conversation: Conversation }) {
  const [first] = c.members
  const unread = c.unread_count > 0
  const preview = c.last_message
    ? `${c.last_message.is_mine ? 'You: ' : ''}${c.last_message.preview ?? ({ video: '🎬 Video', voice: '🎤 Voice note', photo: '📷 Photo', text: '' } as const)[c.last_message.type]}`
    : 'Say hi 👋'

  return (
    <Tap
      onPress={() => router.push({ pathname: '/chat/[id]', params: { id: c.id } })}
      className="active:bg-accent flex-row items-center gap-3 px-5 py-3"
    >
      <Avatar url={first?.avatar_url} name={c.title} />
      <View className="flex-1 gap-0.5">
        <View className="flex-row items-center gap-2">
          <Text className={cn('text-fg-strong text-post flex-1', unread ? 'font-bold' : 'font-semibold')} numberOfLines={1}>
            {c.title}
          </Text>
          {c.muted ? <MutedIcon size={14} className="text-fg-dimmed" /> : null}
          {c.last_message_at ? <Text className="text-fg-dimmed text-meta">{timeAgo(c.last_message_at)}</Text> : null}
        </View>
        <View className="flex-row items-center gap-2">
          <Text className={cn('text-comment flex-1', unread ? 'text-fg' : 'text-muted-foreground')} numberOfLines={1}>
            {preview}
          </Text>
          {unread ? (
            <View className="bg-primary min-w-5 items-center rounded-pill px-1.5 py-0.5">
              <Text className="text-primary-foreground text-[11px] font-bold">{c.unread_count}</Text>
            </View>
          ) : null}
        </View>
      </View>
    </Tap>
  )
}
