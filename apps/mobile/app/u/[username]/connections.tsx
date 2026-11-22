import { FlashList } from '@shopify/flash-list'
import { router, useLocalSearchParams } from 'expo-router'
import { useMemo, useState } from 'react'
import { View } from 'react-native'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { withUniwind } from 'uniwind'
import { Avatar } from '@/components/Avatar'
import { X } from '@/components/icons'
import { Loader, Skeleton } from '@/components/Loader'
import { Segmented } from '@/components/Segmented'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Tap } from '@/components/Tap'
import { Text } from '@/components/ui/text'
import { useConnections, useFollowPerson, type Connection } from '@/features/profile/api'
import { errorMessage } from '@/lib/api'
import { haptics } from '@/lib/haptics'
import { useDebounced } from '@/lib/useDebounced'

const CloseIcon = withUniwind(X)
const TABS: { value: Connection; label: string }[] = [
  { value: 'followers', label: 'Followers' },
  { value: 'following', label: 'Following' },
]

export default function Connections() {
  const params = useLocalSearchParams<{ username: string; tab?: Connection }>()
  const insets = useSafeAreaInsets()
  const [tab, setTab] = useState<Connection>(params.tab ?? 'followers')
  const [search, setSearch] = useState('')
  const q = useDebounced(search.trim())
  const list = useConnections(params.username, tab, q)
  const follow = useFollowPerson()
  const people = useMemo(() => list.data?.pages.flatMap((p) => p.data) ?? [], [list.data])

  return (
    <View className="bg-background flex-1">
      <View style={{ paddingTop: insets.top + 4 }} className="gap-3 px-5 pb-3">
        <View className="-ml-2 flex-row items-center gap-1">
          <Tap accessibilityLabel="Back" hitSlop={12} onPress={() => router.back()} className="size-11 items-center justify-center">
            <CloseIcon size={24} className="text-fg" />
          </Tap>
          <Text className="text-fg-strong text-lg font-bold">@{params.username}</Text>
        </View>
        <Segmented options={TABS} value={tab} onChange={setTab} />
        <Input value={search} onChangeText={setSearch} placeholder="Search" autoCapitalize="none" autoCorrect={false} returnKeyType="search" />
      </View>

      <FlashList
        data={people}
        keyExtractor={(p) => p.id}
        keyboardShouldPersistTaps="handled"
        onEndReached={() => list.hasNextPage && list.fetchNextPage()}
        contentContainerStyle={{ paddingBottom: insets.bottom + 24 }}
        renderItem={({ item }) => (
          <Tap
            onPress={() => item.username && router.push({ pathname: '/u/[username]', params: { username: item.username } })}
            className="active:bg-accent flex-row items-center gap-3 px-5 py-3"
          >
            <Avatar url={item.avatar_url} name={item.display_name} />
            <View className="flex-1">
              <Text className="text-fg-strong font-semibold" numberOfLines={1}>
                {item.display_name}
              </Text>
              <View className="flex-row items-center gap-2">
                <Text className="text-muted-foreground text-sm" numberOfLines={1}>
                  @{item.username}
                </Text>
                {item.viewer.is_following && item.viewer.follows_you ? (
                  <Badge variant="secondary">
                    <Text>Friends</Text>
                  </Badge>
                ) : item.viewer.follows_you ? (
                  <Text className="text-fg-dimmed text-xs">Follows you</Text>
                ) : null}
              </View>
            </View>
            {item.viewer.is_self ? null : (
              <Button
                size="sm"
                variant={item.viewer.is_following ? 'outline' : 'default'}
                onPress={() => {
                  haptics.selection()
                  follow.mutate({ person: item, follow: !item.viewer.is_following })
                }}
              >
                <Text>{item.viewer.is_following ? 'Following' : item.viewer.follows_you ? 'Follow back' : 'Follow'}</Text>
              </Button>
            )}
          </Tap>
        )}
        ListEmptyComponent={
          list.isPending ? (
            <View className="gap-4 px-5 py-2">
              {[0, 1, 2, 3].map((i) => (
                <View key={i} className="flex-row items-center gap-3">
                  <Skeleton className="size-10 rounded-pill" />
                  <View className="flex-1 gap-2">
                    <Skeleton className="h-3.5 w-36" />
                    <Skeleton className="h-3 w-24" />
                  </View>
                </View>
              ))}
            </View>
          ) : list.isError ? (
            <Text className="text-muted-foreground px-8 py-12 text-center">{errorMessage(list.error)}</Text>
          ) : (
            <Text className="text-muted-foreground px-8 py-12 text-center">
              {q ? `No one matches "${q}".` : tab === 'followers' ? 'No followers yet.' : 'Not following anyone yet.'}
            </Text>
          )
        }
        ListFooterComponent={list.isFetchingNextPage ? <Loader /> : null}
      />
    </View>
  )
}
