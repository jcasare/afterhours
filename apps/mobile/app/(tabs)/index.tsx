import { FlashList } from '@shopify/flash-list'
import { router } from 'expo-router'
import { useMemo, useState } from 'react'
import { RefreshControl, View } from 'react-native'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { Fab } from '@/components/Fab'
import { Loader } from '@/components/Loader'
import { SecurityNudge } from '@/components/SecurityNudge'
import { Segmented } from '@/components/Segmented'
import { VerifyCampusBanner } from '@/components/VerifyCampusBanner'
import { Button } from '@/components/ui/button'
import { Text } from '@/components/ui/text'
import { useFeed } from '@/features/feed/api'
import { useUnreadCount } from '@/features/notifications/api'
import { BellButton, ChatButton } from '@/features/notifications/BellButton'
import { useUnreadChats } from '@/features/messaging/api'
import { PostCard, PostGap, PostCardSkeleton } from '@/features/feed/PostCard'
import type { FeedTab } from '@/features/feed/types'
import { useImpressions } from '@/features/feed/useImpressions'
import { errorMessage } from '@/lib/api'
import { useSession } from '@/lib/session'
import { usePullToRefresh } from '@/lib/usePullToRefresh'

const TABS: { value: FeedTab; label: string }[] = [
  { value: 'for_you', label: 'For You' },
  { value: 'following', label: 'Following' },
  { value: 'campus', label: 'Campus' },
]

const EMPTY: Record<FeedTab, { title: string; line: string }> = {
  for_you: { title: 'Quiet on campus', line: 'Be the first to post something today.' },
  following: { title: 'Follow some people', line: 'Posts from people you follow show up here. Find them on Campus.' },
  campus: { title: 'Quiet on campus', line: 'Be the first to post something today.' },
}

function greeting(hour = new Date().getHours()) {
  if (hour < 5) return 'Up late'
  if (hour < 12) return 'Morning'
  if (hour < 17) return 'Afternoon'
  return 'Evening'
}

export default function Home() {
  const insets = useSafeAreaInsets()
  const { me } = useSession()
  const [tab, setTab] = useState<FeedTab>('for_you')
  const feed = useFeed(tab)
  const pull = usePullToRefresh(feed.refetch)
  const impressions = useImpressions(`feed:${tab}`)
  const unread = useUnreadCount()
  const chats = useUnreadChats()
  const posts = useMemo(() => feed.data?.pages.flatMap((p) => p.data) ?? [], [feed.data])

  const compose = () => router.push(me?.is_campus_verified ? '/compose' : '/verify-campus')

  return (
    <View className="bg-background flex-1">
      <FlashList
        data={posts}
        keyExtractor={(post) => post.id}
        renderItem={({ item }) => <PostCard post={item} />}
        ItemSeparatorComponent={PostGap}
        onEndReached={() => feed.hasNextPage && !feed.isFetchingNextPage && feed.fetchNextPage()}
        onEndReachedThreshold={0.6}
        refreshControl={<RefreshControl refreshing={pull.refreshing} onRefresh={() => void pull.onRefresh()} />}
        contentContainerStyle={{ paddingTop: insets.top + 16, paddingBottom: 120 }}
        onViewableItemsChanged={impressions.onViewableItemsChanged}
        viewabilityConfig={impressions.viewabilityConfig}
        ListHeaderComponent={
          <View className="gap-5 px-5 pb-2">
            <View className="flex-row items-start justify-between gap-3">
              <View className="flex-1 gap-1">
                <Text className="text-muted-foreground font-mono text-xs uppercase tracking-widest">
                  {me?.campus?.short_name} · @{me?.username}
                </Text>
                <Text className="text-fg-strong text-headline font-extrabold tracking-tight" numberOfLines={1} adjustsFontSizeToFit minimumFontScale={0.8}>
                  {greeting()}, {me?.display_name?.split(' ')[0]}
                </Text>
              </View>
              <View className="flex-row gap-2">
                <ChatButton count={(chats.data?.conversations ?? 0) + (chats.data?.requests ?? 0)} />
                <BellButton count={unread} />
              </View>
            </View>
            <VerifyCampusBanner />
            <SecurityNudge />
            <Segmented options={TABS} value={tab} onChange={setTab} />
          </View>
        }
        ListEmptyComponent={
          feed.isPending ? (
            <View>
              <PostCardSkeleton />
              <PostCardSkeleton />
            </View>
          ) : feed.isError ? (
            <View className="items-center gap-4 px-8 py-16">
              <Text className="text-fg text-center">{errorMessage(feed.error)}</Text>
              <Button variant="outline" onPress={() => feed.refetch()}>
                <Text>Try again</Text>
              </Button>
            </View>
          ) : (
            <View className="items-center gap-2 px-8 py-16">
              <Text className="text-fg-strong text-xl font-bold">{EMPTY[tab].title}</Text>
              <Text className="text-muted-foreground text-center">{EMPTY[tab].line}</Text>
            </View>
          )
        }
        ListFooterComponent={
          feed.isFetchingNextPage ? (
            <View className="py-8">
              <Loader />
            </View>
          ) : posts.length > 0 && !feed.hasNextPage ? (
            <View className="items-center gap-1 py-10">
              <Text className="text-2xl">✨</Text>
              <Text className="text-fg-strong font-semibold">You're all caught up</Text>
              <Text className="text-muted-foreground text-sm">Go touch grass. We'll be here.</Text>
            </View>
          ) : null
        }
      />
      <Fab label="Create a post" onPress={compose} />
    </View>
  )
}
