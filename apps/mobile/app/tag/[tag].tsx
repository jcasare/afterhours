import { FlashList } from '@shopify/flash-list'
import { router, useLocalSearchParams } from 'expo-router'
import { useMemo, useState } from 'react'
import { Pressable, RefreshControl, View } from 'react-native'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { withUniwind } from 'uniwind'
import { X } from '@/components/icons'
import { Loader } from '@/components/Loader'
import { Segmented } from '@/components/Segmented'
import { Tap } from '@/components/Tap'
import { Text } from '@/components/ui/text'
import { useHashtag, useHashtagPosts } from '@/features/entities/api'
import { PostCard, PostGap, PostCardSkeleton } from '@/features/feed/PostCard'
import { compactCount } from '@/lib/time'
import { usePullToRefresh } from '@/lib/usePullToRefresh'

const CloseIcon = withUniwind(X)

export default function TagScreen() {
  const { tag } = useLocalSearchParams<{ tag: string }>()
  const insets = useSafeAreaInsets()
  const [sort, setSort] = useState<'top' | 'recent'>('top')
  const summary = useHashtag(tag)
  const posts = useHashtagPosts(tag, sort)
  const pull = usePullToRefresh(posts.refetch)
  const items = useMemo(() => posts.data?.pages.flatMap((p) => p.data) ?? [], [posts.data])

  return (
    <View className="bg-background flex-1">
      <FlashList
        data={items}
        keyExtractor={(p) => p.id}
        renderItem={({ item }) => <PostCard post={item} />}
        ItemSeparatorComponent={PostGap}
        onEndReached={() => posts.hasNextPage && posts.fetchNextPage()}
        refreshControl={<RefreshControl refreshing={pull.refreshing} onRefresh={() => void pull.onRefresh()} />}
        contentContainerStyle={{ paddingTop: insets.top + 4, paddingBottom: insets.bottom + 24 }}
        ListHeaderComponent={
          <View className="gap-4 px-5 pb-3">
            <Tap accessibilityLabel="Back" hitSlop={12} onPress={() => router.back()} className="-ml-2 size-11 items-center justify-center">
              <CloseIcon size={24} className="text-fg" />
            </Tap>
            <View className="gap-1">
              <Text className="text-primary text-title font-extrabold tracking-tight">#{summary.data?.tag ?? tag}</Text>
              <Text className="text-muted-foreground">
                {summary.isError ? 'This tag is not available.' : `${compactCount(summary.data?.posts_count ?? 0)} posts`}
              </Text>
            </View>
            <Segmented
              options={[
                { value: 'top', label: 'Top' },
                { value: 'recent', label: 'Recent' },
              ]}
              value={sort}
              onChange={setSort}
            />
          </View>
        }
        ListEmptyComponent={
          posts.isPending ? (
            <View>
              <PostCardSkeleton />
              <PostCardSkeleton />
            </View>
          ) : (
            <Text className="text-muted-foreground px-8 py-12 text-center">No posts you can see with this tag yet. Start one.</Text>
          )
        }
        ListFooterComponent={posts.isFetchingNextPage ? <Loader /> : null}
      />
    </View>
  )
}
