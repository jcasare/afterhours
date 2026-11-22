import { router } from 'expo-router'
import { useState } from 'react'
import { View } from 'react-native'
import { Avatar } from '@/components/Avatar'
import { Skeleton } from '@/components/Loader'
import { Screen } from '@/components/Screen'
import { Input } from '@/components/ui/input'
import { Tap } from '@/components/Tap'
import { Text } from '@/components/ui/text'
import { usePeopleSearch, useTagSearch, useTrending } from '@/features/entities/api'
import { useSession } from '@/lib/session'
import { useDebounced } from '@/lib/useDebounced'

export default function Discover() {
  const { me } = useSession()
  const [search, setSearch] = useState('')
  const q = useDebounced(search.trim().replace(/^[#@]/, ''))
  const searching = q.length >= 2
  const trending = useTrending()
  const people = usePeopleSearch(searching && !search.startsWith('#') ? q : '')
  const tags = useTagSearch(searching && !search.startsWith('@') ? q : '')

  return (
    <Screen>
      <Text className="text-fg-strong text-title font-extrabold tracking-tight">Discover</Text>
      <Input value={search} onChangeText={setSearch} placeholder="Search people and #tags" autoCapitalize="none" autoCorrect={false} returnKeyType="search" />

      {searching ? (
        <View className="gap-5">
          {people.data?.length ? (
            <Section title="People">
              {people.data.map((p) => (
                <Tap
                  key={p.id}
                  onPress={() => p.username && router.push({ pathname: '/u/[username]', params: { username: p.username } })}
                  className="active:bg-accent flex-row items-center gap-3 rounded-md py-2"
                >
                  <Avatar url={p.avatar_url} name={p.display_name} />
                  <View>
                    <Text className="text-fg-strong font-semibold">{p.display_name}</Text>
                    <Text className="text-muted-foreground text-sm">@{p.username}</Text>
                  </View>
                </Tap>
              ))}
            </Section>
          ) : null}
          {tags.data?.length ? (
            <Section title="Tags">
              {tags.data.map((t) => (
                <TagRow key={t.tag} tag={t.tag} meta={`${t.posts_count} posts`} />
              ))}
            </Section>
          ) : null}
          {!people.isFetching && !tags.isFetching && !people.data?.length && !tags.data?.length ? (
            <Text className="text-muted-foreground py-6 text-center">Nothing matches “{q}”.</Text>
          ) : null}
        </View>
      ) : (
        <Section title={`Trending at ${me?.campus?.short_name ?? 'your campus'}`}>
          {trending.isPending ? (
            [0, 1, 2, 3].map((i) => <Skeleton key={i} className="h-12 w-full" />)
          ) : trending.data?.length ? (
            trending.data.map((t, i) => <TagRow key={t.tag} tag={t.tag} rank={i + 1} meta={`${t.people} ${t.people === 1 ? 'person' : 'people'} posting`} />)
          ) : (
            <Text className="text-muted-foreground py-4">Nothing trending yet. Start a #tag and get people talking.</Text>
          )}
        </Section>
      )}
    </Screen>
  )
}

function Section({ title, children }: { title: string; children: React.ReactNode }) {
  return (
    <View className="gap-2">
      <Text className="text-muted-foreground text-sm font-semibold uppercase tracking-widest">{title}</Text>
      {children}
    </View>
  )
}

function TagRow({ tag, meta, rank }: { tag: string; meta: string; rank?: number }) {
  return (
    <Tap onPress={() => router.push({ pathname: '/tag/[tag]', params: { tag } })} className="active:bg-accent flex-row items-center gap-4 rounded-md py-2.5">
      {rank ? <Text className="text-fg-dimmed font-mono-medium w-6 text-lg">{rank}</Text> : null}
      <View className="flex-1">
        <Text className="text-fg-strong text-lg font-bold">#{tag}</Text>
        <Text className="text-muted-foreground text-sm">{meta}</Text>
      </View>
    </Tap>
  )
}
