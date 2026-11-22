import { useInfiniteQuery, useQuery } from '@tanstack/react-query'
import { api, unwrap } from '@/lib/api'

export function useHashtag(tag: string) {
  return useQuery({
    queryKey: ['hashtag', tag.toLowerCase()],
    queryFn: () => unwrap(api.GET('/hashtags/{tag}', { params: { path: { tag } } })).then((r) => r.data),
  })
}

export function useHashtagPosts(tag: string, sort: 'recent' | 'top') {
  return useInfiniteQuery({
    queryKey: ['hashtag-posts', tag.toLowerCase(), sort],
    queryFn: ({ pageParam }) =>
      unwrap(api.GET('/hashtags/{tag}/posts', { params: { path: { tag }, query: { sort, cursor: pageParam } } })),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (page) => page.meta.next_cursor ?? undefined,
  })
}

export function useTrending() {
  return useQuery({
    queryKey: ['trending'],
    queryFn: () => unwrap(api.GET('/hashtags/trending')).then((r) => r.data),
    staleTime: 5 * 60_000,
  })
}

export function usePeopleSearch(q: string) {
  return useQuery({
    queryKey: ['people-search', q],
    queryFn: () => unwrap(api.GET('/people/search', { params: { query: { q } } })).then((r) => r.data),
    enabled: q.length >= 2,
  })
}

export function useTagSearch(q: string) {
  return useQuery({
    queryKey: ['tag-search', q],
    queryFn: () => unwrap(api.GET('/hashtags/search', { params: { query: { q } } })).then((r) => r.data),
    enabled: q.length >= 2,
  })
}
