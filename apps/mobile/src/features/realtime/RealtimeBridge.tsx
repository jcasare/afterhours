import NetInfo from '@react-native-community/netinfo'
import { focusManager, onlineManager, useQueryClient } from '@tanstack/react-query'
import { useEffect, useRef } from 'react'
import { AppState } from 'react-native'
import { updatePost } from '@/features/feed/cache'
import { connectRealtime, disconnectRealtime, useRealtimeStatus } from '@/lib/realtime'
import { useSession } from '@/lib/session'
import { usePrivateChannel } from './useChannel'

// Coming back to the app or getting signal back refetches anything stale.
focusManager.setEventListener((setFocused) => {
  const sub = AppState.addEventListener('change', (state) => setFocused(state === 'active'))
  return () => sub.remove()
})
onlineManager.setEventListener((setOnline) => NetInfo.addEventListener((s) => setOnline(Boolean(s.isConnected))))

const INBOX_DEBOUNCE_MS = 250

/** Owns the socket for the signed-in user: inbox signals, live post removals, catch-up after drops. */
export function RealtimeBridge() {
  const { status, me } = useSession()
  const client = useQueryClient()
  const live = useRealtimeStatus()
  const dropped = useRef(false)
  const pending = useRef<ReturnType<typeof setTimeout>>(undefined)

  useEffect(() => {
    if (status !== 'signed-in') return
    connectRealtime()
    return () => disconnectRealtime()
  }, [status])

  // Anything missed while the socket was down comes back with one refetch.
  useEffect(() => {
    if (live === 'offline') dropped.current = true
    if (live === 'connected' && dropped.current) {
      dropped.current = false
      void client.invalidateQueries({ queryKey: ['inbox'] })
      void client.invalidateQueries({ queryKey: ['messages'] })
    }
  }, [live, client])

  const refreshInbox = () => {
    clearTimeout(pending.current)
    pending.current = setTimeout(() => void client.invalidateQueries({ queryKey: ['inbox'] }), INBOX_DEBOUNCE_MS)
  }

  usePrivateChannel(me ? `users.${me.id}` : null, {
    'message.created': refreshInbox,
    'message.deleted': refreshInbox,
    'conversation.read': refreshInbox,
    'conversation.updated': refreshInbox,
  })

  usePublicChannel('posts', 'post.removed', ({ id }: { id: string }) => updatePost(client, id, () => null))

  return null
}

function usePublicChannel(name: string, event: string, handler: (payload: any) => void) {
  const live = useRealtimeStatus()
  const ref = useRef(handler)
  ref.current = handler

  useEffect(() => {
    const echo = connectRealtime()
    if (!echo || live === 'off') return
    echo.channel(name).listen(`.${event}`, (payload: unknown) => ref.current(payload))
    return () => echo.leave(name)
  }, [name, event, live === 'off'])
}
