import type { InfiniteData, QueryClient } from '@tanstack/react-query'
import type { Post, PostPage } from './types'

export const feedKeys = {
  all: ['feed'] as const,
  tab: (tab: string) => ['feed', tab] as const,
  post: (id: string) => ['post', id] as const,
  comments: (id: string) => ['comments', id] as const,
  userPosts: (username: string) => ['user-posts', username] as const,
  profile: (username: string) => ['profile', username] as const,
}

const PAGED_ROOTS = new Set(['feed', 'user-posts'])

/** Applies one change to a post wherever it is cached: feed tabs, profile lists and detail. */
export function updatePost(client: QueryClient, id: string, update: (post: Post) => Post | null) {
  for (const [key, data] of client.getQueriesData<InfiniteData<PostPage> | Post>({})) {
    if (!data) continue

    if (PAGED_ROOTS.has(String(key[0])) && 'pages' in data) {
      client.setQueryData<InfiniteData<PostPage>>(key, {
        ...data,
        pages: data.pages.map((page) => ({
          ...page,
          data: page.data.flatMap((post) => (post.id === id ? (update(post) ?? []) : [post])),
        })),
      })
    } else if (key[0] === 'post' && key[1] === id && 'id' in data) {
      const next = update(data)
      next ? client.setQueryData(key, next) : client.removeQueries({ queryKey: key })
    }
  }
}

/** Removes every post by an author, e.g. after blocking them. */
export function removeAuthor(client: QueryClient, authorId: string) {
  for (const [key, data] of client.getQueriesData<InfiniteData<PostPage>>({ queryKey: feedKeys.all })) {
    if (!data) continue
    client.setQueryData<InfiniteData<PostPage>>(key, {
      ...data,
      pages: data.pages.map((page) => ({ ...page, data: page.data.filter((p) => p.author.id !== authorId) })),
    })
  }
}
