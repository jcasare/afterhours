import { useEffect, useRef } from 'react'
import { getEcho, useRealtimeStatus } from '@/lib/realtime'

type Handlers = Record<string, (payload: any) => void>

/** Listens to broadcast events (names as sent by the API) on a private channel while mounted. */
export function usePrivateChannel(name: string | null, handlers: Handlers) {
  const status = useRealtimeStatus()
  const ref = useRef(handlers)
  ref.current = handlers
  const events = Object.keys(handlers).join('|')

  useEffect(() => {
    const echo = getEcho()
    if (!echo || !name) return
    const channel = echo.private(name)
    const names = events.split('|').filter(Boolean)
    names.forEach((event) => channel.listen(`.${event}`, (payload: unknown) => ref.current[event]?.(payload)))
    return () => echo.leave(name)
  }, [name, events, status === 'off'])
}
