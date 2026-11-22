import type { Schemas } from '@afterhours/api-client'
import { useInfiniteQuery, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import * as Notifications from 'expo-notifications'
import { useEffect } from 'react'
import { api, unwrap } from '@/lib/api'

const keys = { list: ['activity'] as const, unread: ['activity', 'unread'] as const, settings: ['notification-settings'] as const }

export function useActivity() {
  return useInfiniteQuery({
    queryKey: keys.list,
    queryFn: ({ pageParam }) => unwrap(api.GET('/me/activity', { params: { query: { cursor: pageParam } } })),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (page) => page.meta.next_cursor ?? undefined,
  })
}

/** Polled until realtime arrives with messaging. Keeps the app icon badge in step. */
export function useUnreadCount(enabled = true) {
  const query = useQuery({
    queryKey: keys.unread,
    queryFn: () => unwrap(api.GET('/me/activity/unread')).then((r) => r.data.count),
    enabled,
    refetchInterval: 60_000,
  })

  useEffect(() => {
    if (query.data !== undefined) void Notifications.setBadgeCountAsync(query.data).catch(() => undefined)
  }, [query.data])

  return query.data ?? 0
}

export function useMarkRead() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: () => unwrap(api.POST('/me/activity/read')).then((r) => r.data.count),
    onSuccess: (count) => client.setQueryData(keys.unread, count),
  })
}

export function useNotificationSettings() {
  return useQuery({ queryKey: keys.settings, queryFn: () => unwrap(api.GET('/me/notification-settings')).then((r) => r.data) })
}

export function useUpdateNotificationSettings() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (body: Schemas['NotificationSettings']) =>
      unwrap(api.PATCH('/me/notification-settings', { body })).then((r) => r.data),
    onMutate: (body) => {
      const previous = client.getQueryData<Schemas['NotificationSettings']>(keys.settings)
      client.setQueryData(keys.settings, { ...previous, ...body })
      return { previous }
    },
    onError: (_e, _b, context) => client.setQueryData(keys.settings, context?.previous),
    onSuccess: (data) => client.setQueryData(keys.settings, data),
  })
}
