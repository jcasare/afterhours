import type { Schemas } from '@afterhours/api-client'
import { useInfiniteQuery, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, expectOk, unwrap } from '@/lib/api'
import { feedKeys, removeAuthor, updatePost } from './cache'
import type { FeedTab, Post, ReactionType } from './types'

const nextCursor = (page: { meta: { next_cursor: string | null } }) => page.meta.next_cursor ?? undefined

export function useFeed(tab: FeedTab) {
  return useInfiniteQuery({
    queryKey: feedKeys.tab(tab),
    queryFn: ({ pageParam }) => unwrap(api.GET('/feed', { params: { query: { tab, cursor: pageParam } } })),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: nextCursor,
  })
}

export function usePost(id: string) {
  return useQuery({
    queryKey: feedKeys.post(id),
    queryFn: () => unwrap(api.GET('/posts/{post}', { params: { path: { post: id } } })).then((r) => r.data),
  })
}

export function useUserPosts(username: string) {
  return useInfiniteQuery({
    queryKey: feedKeys.userPosts(username),
    queryFn: ({ pageParam }) =>
      unwrap(api.GET('/users/{username}/posts', { params: { path: { username }, query: { cursor: pageParam } } })),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: nextCursor,
  })
}

/** Optimistic: the count and emoji change instantly, and roll back if the request fails. */
export function useReact() {
  const client = useQueryClient()

  return useMutation({
    mutationFn: ({ post, type }: { post: Post; type: ReactionType | null }) =>
      type
        ? unwrap(api.PUT('/posts/{post}/reaction', { params: { path: { post: post.id } }, body: { type } }))
        : unwrap(api.DELETE('/posts/{post}/reaction', { params: { path: { post: post.id } } })),
    onMutate: ({ post, type }) => {
      const had = post.viewer.reaction !== null
      const delta = type && !had ? 1 : !type && had ? -1 : 0
      updatePost(client, post.id, (p) => ({
        ...p,
        viewer: { ...p.viewer, reaction: type },
        counts: { ...p.counts, reactions: Math.max(0, p.counts.reactions + delta) },
      }))
      return { previous: post }
    },
    onError: (_error, { post }, context) => {
      if (context) updatePost(client, post.id, () => context.previous)
    },
    onSuccess: ({ data }, { post }) =>
      updatePost(client, post.id, (p) => ({ ...p, counts: { ...p.counts, reactions: data.reactions } })),
  })
}

export function useCreatePost() {
  const client = useQueryClient()

  return useMutation({
    mutationFn: (body: Schemas['CreatePostRequest']) => unwrap(api.POST('/posts', { body })).then((r) => r.data),
    onSuccess: () => client.invalidateQueries({ queryKey: feedKeys.all }),
  })
}

export function useDeletePost() {
  const client = useQueryClient()

  return useMutation({
    mutationFn: (post: Post) => expectOk(api.DELETE('/posts/{post}', { params: { path: { post: post.id } } })),
    onSuccess: (_r, post) => updatePost(client, post.id, () => null),
  })
}

export function useReport() {
  return useMutation({
    mutationFn: (body: { subject_type: 'post' | 'comment' | 'user' | 'message'; subject_id: string; reason: Schemas['ReportReason'] }) =>
      unwrap(api.POST('/reports', { body })),
  })
}

export function useBlock() {
  const client = useQueryClient()

  return useMutation({
    mutationFn: (author: { id: string; username: string | null }) =>
      expectOk(api.PUT('/users/{username}/block', { params: { path: { username: author.username ?? '' } } })),
    onSuccess: (_r, author) => {
      removeAuthor(client, author.id)
      void client.invalidateQueries({ queryKey: feedKeys.profile(author.username ?? '') })
    },
  })
}
