import type { Schemas } from '@afterhours/api-client'
import { useInfiniteQuery, useMutation, useQuery, useQueryClient, type InfiniteData } from '@tanstack/react-query'
import * as Crypto from 'expo-crypto'
import { useEffect, useRef } from 'react'
import { AppState } from 'react-native'
import { api, expectOk, unwrap } from '@/lib/api'
import { isRealtimeLive } from '@/lib/realtime'
import { usePrivateChannel } from '@/features/realtime/useChannel'
import { useSession } from '@/lib/session'

export type Conversation = Schemas['Conversation']
export type Message = Schemas['Message'] & { pending?: 'sending' | 'failed'; localMediaUri?: string }
type Page = { data: Message[]; meta?: Schemas['CursorMeta'] }

const POLL_MS = 3_000

export const chatKeys = {
  inbox: (state: 'active' | 'requested') => ['inbox', state] as const,
  unread: ['inbox', 'unread'] as const,
  conversation: (id: string) => ['conversation', id] as const,
  messages: (id: string) => ['messages', id] as const,
}

export function useInbox(state: 'active' | 'requested') {
  return useInfiniteQuery({
    queryKey: chatKeys.inbox(state),
    queryFn: ({ pageParam }) => unwrap(api.GET('/conversations', { params: { query: { state, cursor: pageParam } } })),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (page) => page.meta.next_cursor ?? undefined,
    refetchInterval: () => (isRealtimeLive() ? false : 15_000),
  })
}

export function useUnreadChats() {
  const { status } = useSession()
  return useQuery({
    queryKey: chatKeys.unread,
    queryFn: () => unwrap(api.GET('/conversations/unread')).then((r) => r.data),
    enabled: status === 'signed-in',
    refetchInterval: () => (isRealtimeLive() ? false : 20_000),
  })
}

export function useConversation(id: string) {
  return useQuery({
    queryKey: chatKeys.conversation(id),
    queryFn: () => unwrap(api.GET('/conversations/{conversation}', { params: { path: { conversation: id } } })).then((r) => r.data),
  })
}

export function useStartChat() {
  return useMutation({
    mutationFn: (username: string) => unwrap(api.POST('/conversations', { body: { username } })).then((r) => r.data),
  })
}

/**
 * Newest first. Live events pull new messages the moment they're sent; polling
 * only runs while the live connection is down.
 */
export function useMessages(id: string, onEvent?: (name: 'message.created', payload: { sender_id: string }) => void) {
  const client = useQueryClient()
  const query = useInfiniteQuery({
    queryKey: chatKeys.messages(id),
    queryFn: ({ pageParam }): Promise<Page> =>
      unwrap(api.GET('/conversations/{conversation}/messages', { params: { path: { conversation: id }, query: { cursor: pageParam } } })),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (page) => page.meta?.next_cursor ?? undefined,
  })

  const fetchNew = async () => {
    const data = client.getQueryData<InfiniteData<Page>>(chatKeys.messages(id))
    const newest = data?.pages[0]?.data.find((m) => !m.pending)?.id
    if (!newest) return void client.invalidateQueries({ queryKey: chatKeys.messages(id) })
    const fresh = await unwrap(
      api.GET('/conversations/{conversation}/messages', { params: { path: { conversation: id }, query: { after: newest } } }),
    ).catch(() => null)
    if (fresh?.data.length) merge(client, id, [...fresh.data].reverse())
  }

  usePrivateChannel(`conversations.${id}`, {
    'message.created': (payload) => {
      onEvent?.('message.created', payload)
      void fetchNew()
    },
    'message.updated': () => client.invalidateQueries({ queryKey: chatKeys.messages(id) }),
    'message.deleted': () => client.invalidateQueries({ queryKey: chatKeys.messages(id) }),
    'conversation.read': () => client.invalidateQueries({ queryKey: chatKeys.conversation(id) }),
    'conversation.updated': () => client.invalidateQueries({ queryKey: chatKeys.conversation(id) }),
  })

  const fetchNewRef = useRef(fetchNew)
  fetchNewRef.current = fetchNew
  useEffect(() => {
    const timer = setInterval(() => {
      if (AppState.currentState === 'active' && !isRealtimeLive()) void fetchNewRef.current()
    }, POLL_MS)
    return () => clearInterval(timer)
  }, [])

  return query
}

/** Adds or replaces messages at the top of page one, matching on server id or client id. */
function merge(client: ReturnType<typeof useQueryClient>, id: string, incoming: Message[]) {
  client.setQueryData<InfiniteData<Page>>(chatKeys.messages(id), (data) => {
    if (!data) return data
    const [first, ...rest] = data.pages
    let list = [...first.data]
    for (const message of incoming) {
      const at = list.findIndex((m) => m.id === message.id || m.client_id === message.client_id)
      if (at >= 0) list[at] = message
      else list = [message, ...list]
    }
    return { ...data, pages: [{ ...first, data: list }, ...rest] }
  })
}

type Outgoing = { type: 'text' | 'photo' | 'video' | 'voice'; body?: string; mediaId?: string; localMediaUri?: string; replyTo?: Message | null }

/** Shows the message instantly as "sending", then swaps in the server copy or marks it failed for retry. */
export function useSendMessage(id: string) {
  const client = useQueryClient()
  const { me } = useSession()

  return useMutation({
    mutationFn: ({ clientId, out }: { clientId: string; out: Outgoing }) =>
      unwrap(
        api.POST('/conversations/{conversation}/messages', {
          params: { path: { conversation: id } },
          body: { client_id: clientId, type: out.type, body: out.body, media_id: out.mediaId, reply_to_id: out.replyTo?.id },
        }),
      ).then((r) => r.data),
    onMutate: ({ clientId, out }) => {
      merge(client, id, [
        {
          id: `local-${clientId}`,
          client_id: clientId,
          type: out.type,
          body: out.body ?? null,
          sender: me ? { id: me.id, username: me.username, display_name: me.display_name, avatar_url: me.avatar_url } : null,
          is_mine: true,
          media: null,
          media_hidden: false,
          reply_to: out.replyTo ? { id: out.replyTo.id, preview: out.replyTo.body ?? 'Attachment', sender_name: out.replyTo.sender?.display_name ?? null } : null,
          reactions: [],
          deleted: false,
          created_at: new Date().toISOString(),
          pending: 'sending',
          localMediaUri: out.localMediaUri,
        },
      ])
    },
    onSuccess: (message) => {
      merge(client, id, [message])
      void client.invalidateQueries({ queryKey: ['inbox'] })
    },
    onError: (_e, { clientId }) =>
      client.setQueryData<InfiniteData<Page>>(chatKeys.messages(id), (data) =>
        data && {
          ...data,
          pages: data.pages.map((p) => ({ ...p, data: p.data.map((m) => (m.client_id === clientId ? { ...m, pending: 'failed' as const } : m)) })),
        },
      ),
  })
}

export const newClientId = () => Crypto.randomUUID()

export function useMarkChatRead(id: string) {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (messageId: string) =>
      expectOk(api.POST('/conversations/{conversation}/read', { params: { path: { conversation: id } }, body: { message_id: messageId } })),
    onSuccess: () => {
      void client.invalidateQueries({ queryKey: chatKeys.unread })
      void client.invalidateQueries({ queryKey: chatKeys.inbox('active') })
    },
  })
}

export function useChatActions(id: string) {
  const client = useQueryClient()
  const refresh = () => {
    void client.invalidateQueries({ queryKey: chatKeys.conversation(id) })
    void client.invalidateQueries({ queryKey: ['inbox'] })
  }
  const path = { params: { path: { conversation: id } } }

  return {
    accept: useMutation({ mutationFn: () => unwrap(api.POST('/conversations/{conversation}/accept', path)), onSuccess: refresh }),
    leave: useMutation({ mutationFn: () => expectOk(api.DELETE('/conversations/{conversation}', path)), onSuccess: refresh }),
    mute: useMutation({
      mutationFn: (muted: boolean) => unwrap(api.PATCH('/conversations/{conversation}', { ...path, body: { muted } })),
      onSuccess: refresh,
    }),
    react: useMutation({
      mutationFn: ({ messageId, type }: { messageId: string; type: Schemas['ReactionType'] }) =>
        expectOk(api.PUT('/messages/{message}/reaction', { params: { path: { message: messageId } }, body: { type } })),
      onSuccess: () => client.invalidateQueries({ queryKey: chatKeys.messages(id) }),
    }),
    remove: useMutation({
      mutationFn: (messageId: string) => expectOk(api.DELETE('/messages/{message}', { params: { path: { message: messageId } } })),
      onSuccess: () => client.invalidateQueries({ queryKey: chatKeys.messages(id) }),
    }),
  }
}
