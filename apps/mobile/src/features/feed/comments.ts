import { useInfiniteQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import { api, expectOk, unwrap } from '@/lib/api'
import { feedKeys, updatePost } from './cache'

export function useComments(postId: string) {
  return useInfiniteQuery({
    queryKey: feedKeys.comments(postId),
    queryFn: ({ pageParam }) =>
      unwrap(api.GET('/posts/{post}/comments', { params: { path: { post: postId }, query: { cursor: pageParam } } })),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (page) => page.meta.next_cursor ?? undefined,
    // Stopgap until realtime: new replies show up within a few seconds while the post is open.
    refetchInterval: 5_000,
  })
}

const bumpComments = (delta: number) => (p: Parameters<Parameters<typeof updatePost>[2]>[0]) => ({
  ...p,
  counts: { ...p.counts, comments: Math.max(0, p.counts.comments + delta) },
})

export function useAddComment(postId: string) {
  const client = useQueryClient()

  return useMutation({
    mutationFn: (body: { body?: string; media_id?: string; parent_id?: string | null; anonymous?: boolean }) =>
      unwrap(api.POST('/posts/{post}/comments', { params: { path: { post: postId } }, body })).then((r) => r.data),
    onSuccess: () => {
      updatePost(client, postId, bumpComments(1))
      void client.invalidateQueries({ queryKey: feedKeys.comments(postId) })
      // The first comment locks how you appear in this thread.
      void client.invalidateQueries({ queryKey: feedKeys.post(postId) })
    },
  })
}

export function useDeleteComment(postId: string) {
  const client = useQueryClient()

  return useMutation({
    mutationFn: (comment: { id: string; replies_count: number }) =>
      expectOk(api.DELETE('/comments/{comment}', { params: { path: { comment: comment.id } } })),
    onSuccess: (_r, comment) => {
      updatePost(client, postId, bumpComments(-(1 + comment.replies_count)))
      void client.invalidateQueries({ queryKey: feedKeys.comments(postId) })
    },
  })
}
