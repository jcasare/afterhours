import { useInfiniteQuery, useMutation, useQuery, useQueryClient, type InfiniteData } from '@tanstack/react-query'
import type { Schemas } from '@afterhours/api-client'
import { api, expectOk, unwrap } from '@/lib/api'
import { feedKeys } from '@/features/feed/cache'

type Profile = Schemas['Profile']

export function useProfile(username: string) {
  return useQuery({
    queryKey: feedKeys.profile(username),
    queryFn: () => unwrap(api.GET('/users/{username}', { params: { path: { username } } })).then((r) => r.data),
  })
}

/** Optimistic follow toggle with follower count. */
export function useFollow(username: string) {
  const client = useQueryClient()
  const key = feedKeys.profile(username)

  return useMutation({
    mutationFn: (follow: boolean) =>
      expectOk(
        follow
          ? api.PUT('/users/{username}/follow', { params: { path: { username } } })
          : api.DELETE('/users/{username}/follow', { params: { path: { username } } }),
      ),
    onMutate: (follow) => {
      const previous = client.getQueryData<Profile>(key)
      if (previous) {
        client.setQueryData<Profile>(key, {
          ...previous,
          viewer: { ...previous.viewer, is_following: follow },
          counts: { ...previous.counts, followers: previous.counts.followers + (follow ? 1 : -1) },
        })
      }
      return { previous }
    },
    onError: (_e, _v, context) => context?.previous && client.setQueryData(key, context.previous),
    onSettled: () => client.invalidateQueries({ queryKey: feedKeys.tab('following') }),
  })
}

export function useUnblock(username: string) {
  const client = useQueryClient()
  return useMutation({
    mutationFn: () => expectOk(api.DELETE('/users/{username}/block', { params: { path: { username } } })),
    onSuccess: () => client.invalidateQueries({ queryKey: feedKeys.profile(username) }),
  })
}

export type Connection = 'followers' | 'following'
type Person = Schemas['Person']
type PersonPage = Schemas['PersonPage']

export function useConnections(username: string, kind: Connection, q: string) {
  return useInfiniteQuery({
    queryKey: ['connections', username, kind, q],
    queryFn: ({ pageParam }) =>
      unwrap(
        kind === 'followers'
          ? api.GET('/users/{username}/followers', { params: { path: { username }, query: { q: q || undefined, cursor: pageParam } } })
          : api.GET('/users/{username}/following', { params: { path: { username }, query: { q: q || undefined, cursor: pageParam } } }),
      ),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (page) => page.meta.next_cursor ?? undefined,
  })
}

/** Follow toggle from a list row: optimistic in every cached list that shows this person. */
export function useFollowPerson() {
  const client = useQueryClient()

  const apply = (id: string, following: boolean) => {
    for (const [key, data] of client.getQueriesData<InfiniteData<PersonPage>>({ queryKey: ['connections'] })) {
      if (!data) continue
      client.setQueryData<InfiniteData<PersonPage>>(key, {
        ...data,
        pages: data.pages.map((page) => ({
          ...page,
          data: page.data.map((p: Person) => (p.id === id ? { ...p, viewer: { ...p.viewer, is_following: following } } : p)),
        })),
      })
    }
  }

  return useMutation({
    mutationFn: ({ person, follow }: { person: Person; follow: boolean }) => {
      const params = { params: { path: { username: person.username ?? '' } } }
      return expectOk(follow ? api.PUT('/users/{username}/follow', params) : api.DELETE('/users/{username}/follow', params))
    },
    onMutate: ({ person, follow }) => apply(person.id, follow),
    onError: (_e, { person, follow }) => apply(person.id, !follow),
    onSettled: (_r, _e, { person }) => client.invalidateQueries({ queryKey: feedKeys.profile(person.username ?? '') }),
  })
}
