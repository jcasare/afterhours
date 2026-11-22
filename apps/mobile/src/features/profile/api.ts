import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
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
