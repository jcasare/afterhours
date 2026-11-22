import { FlashList } from '@shopify/flash-list'
import { router, useLocalSearchParams } from 'expo-router'
import { useMemo, useState } from 'react'
import { Pressable, View } from 'react-native'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { withUniwind } from 'uniwind'
import { Avatar } from '@/components/Avatar'
import { Ellipsis, X } from '@/components/icons'
import { Loader, Skeleton } from '@/components/Loader'
import { Sheet, SheetItem } from '@/components/Sheet'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Tap } from '@/components/Tap'
import { Text } from '@/components/ui/text'
import { useBlock, useReport, useUserPosts } from '@/features/feed/api'
import { PostCard, PostGap } from '@/features/feed/PostCard'
import { REPORT_REASONS } from '@/features/feed/types'
import { useStartChat } from '@/features/messaging/api'
import { useFollow, useProfile, useUnblock } from '@/features/profile/api'
import { haptics } from '@/lib/haptics'
import { compactCount } from '@/lib/time'

const MoreIcon = withUniwind(Ellipsis)
const CloseIcon = withUniwind(X)

export default function UserProfile() {
  const { username } = useLocalSearchParams<{ username: string }>()
  const insets = useSafeAreaInsets()
  const profile = useProfile(username)
  const posts = useUserPosts(username)
  const follow = useFollow(username)
  const unblock = useUnblock(username)
  const startChat = useStartChat()
  const [menu, setMenu] = useState<'menu' | 'report' | null>(null)
  const block = useBlock()
  const report = useReport()
  const items = useMemo(() => posts.data?.pages.flatMap((p) => p.data) ?? [], [posts.data])
  const p = profile.data

  if (profile.isError) {
    return (
      <View style={{ paddingTop: insets.top + 24 }} className="bg-background flex-1 items-center gap-4 px-8">
        <Text className="text-fg-strong text-xl font-bold">Profile not found</Text>
        <Button variant="outline" onPress={() => router.back()}>
          <Text>Go back</Text>
        </Button>
      </View>
    )
  }

  return (
    <View className="bg-background flex-1">
      <View style={{ paddingTop: insets.top + 4 }} className="flex-row items-center justify-between px-3">
        <Tap accessibilityLabel="Back" hitSlop={12} onPress={() => router.back()} className="size-11 items-center justify-center">
          <CloseIcon size={24} className="text-fg" />
        </Tap>
        {p && !p.viewer.is_self ? (
          <Tap accessibilityLabel="More options" hitSlop={12} onPress={() => setMenu('menu')} className="size-11 items-center justify-center">
            <MoreIcon size={22} className="text-fg" />
          </Tap>
        ) : null}
      </View>

      <FlashList
        data={p?.viewer.is_blocked ? [] : items}
        keyExtractor={(post) => post.id}
        renderItem={({ item }) => <PostCard post={item} />}
        ItemSeparatorComponent={PostGap}
        onEndReached={() => posts.hasNextPage && posts.fetchNextPage()}
        contentContainerStyle={{ paddingBottom: insets.bottom + 32 }}
        ListHeaderComponent={
          <View className="gap-4 px-5 pb-4">
            {p ? (
              <>
                <View className="flex-row items-center gap-4">
                  <Avatar url={p.avatar_url} name={p.display_name} size="lg" />
                  <View className="flex-1 gap-1">
                    <Text className="text-fg-strong text-2xl font-bold">{p.display_name}</Text>
                    <Text className="text-muted-foreground">@{p.username}</Text>
                    <View className="flex-row gap-2">
                      {p.campus ? (
                        <Badge variant="secondary">
                          <Text>{p.campus}</Text>
                        </Badge>
                      ) : null}
                      {p.is_campus_verified ? (
                        <Badge>
                          <Text>Verified</Text>
                        </Badge>
                      ) : null}
                      {p.viewer.is_friend ? (
                        <Badge variant="secondary">
                          <Text>Friends</Text>
                        </Badge>
                      ) : p.viewer.follows_you ? (
                        <Badge variant="outline">
                          <Text>Follows you</Text>
                        </Badge>
                      ) : null}
                    </View>
                  </View>
                </View>
                {p.bio ? <Text className="text-fg">{p.bio}</Text> : null}
                {p.is_restricted ? (
                  <Text className="text-fg-dimmed text-sm">This profile is only fully visible to the people its owner chose.</Text>
                ) : null}
                <View className="flex-row gap-6">
                  <Text className="text-muted-foreground">
                    <Text className="text-fg-strong font-mono-medium">{compactCount(p.counts.posts)}</Text> Posts
                  </Text>
                  {(['followers', 'following'] as const).map((k) => (
                    <Pressable
                      key={k}
                      accessibilityRole="link"
                      disabled={p.is_restricted}
                      onPress={() => router.push({ pathname: '/u/[username]/connections', params: { username, tab: k } })}
                    >
                      <Text className="text-muted-foreground">
                        <Text className="text-fg-strong font-mono-medium">{compactCount(p.counts[k])}</Text>{' '}
                        {k === 'followers' ? 'Followers' : 'Following'}
                      </Text>
                    </Pressable>
                  ))}
                </View>
                {p.viewer.is_self ? null : p.viewer.is_blocked ? (
                  <Button variant="outline" loading={unblock.isPending} onPress={() => unblock.mutate()}>
                    <Text>Unblock</Text>
                  </Button>
                ) : (
                  <View className="flex-row gap-3">
                    <Button
                      className="flex-1"
                      variant={p.viewer.is_following ? 'outline' : 'default'}
                      onPress={() => {
                        haptics.selection()
                        follow.mutate(!p.viewer.is_following)
                      }}
                    >
                      <Text>{p.viewer.is_following ? 'Following' : p.viewer.follows_you ? 'Follow back' : 'Follow'}</Text>
                    </Button>
                    <Button
                      className="flex-1"
                      variant="secondary"
                      loading={startChat.isPending}
                      onPress={() =>
                        startChat.mutate(username, { onSuccess: (c) => router.push({ pathname: '/chat/[id]', params: { id: c.id } }) })
                      }
                    >
                      <Text>Message</Text>
                    </Button>
                  </View>
                )}
              </>
            ) : (
              <View className="flex-row items-center gap-4">
                <Skeleton className="size-20 rounded-pill" />
                <View className="flex-1 gap-2">
                  <Skeleton className="h-5 w-40" />
                  <Skeleton className="h-4 w-24" />
                </View>
              </View>
            )}
          </View>
        }
        ListEmptyComponent={
          posts.isPending ? (
            <View className="py-10">
              <Loader />
            </View>
          ) : (
            <Text className="text-muted-foreground py-10 text-center">
              {p?.viewer.is_blocked ? "You've blocked this account." : 'No posts yet.'}
            </Text>
          )
        }
      />

      {p ? (
        <Sheet open={menu !== null} onClose={() => setMenu(null)} title={menu === 'report' ? 'Why are you reporting this account?' : undefined}>
          {menu === 'report' ? (
            REPORT_REASONS.map((reason) => (
              <SheetItem
                key={reason.value}
                label={reason.label}
                onPress={() =>
                  report.mutate(
                    { subject_type: 'user', subject_id: p.id, reason: reason.value },
                    { onSuccess: () => (haptics.success(), setMenu(null)) },
                  )
                }
              />
            ))
          ) : (
            <>
              {!p.viewer.is_blocked ? (
                <SheetItem label={`Block @${p.username}`} destructive onPress={() => block.mutate(p, { onSuccess: () => setMenu(null) })} />
              ) : null}
              <SheetItem label="Report account" destructive onPress={() => setMenu('report')} />
              <SheetItem label="Cancel" onPress={() => setMenu(null)} />
            </>
          )}
        </Sheet>
      ) : null}
    </View>
  )
}
