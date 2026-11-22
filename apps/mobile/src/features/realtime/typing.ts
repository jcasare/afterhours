import { useCallback, useEffect, useRef, useState } from 'react'
import { getEcho, useRealtimeStatus } from '@/lib/realtime'
import { usePreferences } from '@/lib/preferences'

/** What crosses the wire: rhythm, rough length and loudness. Never the text or the audio. */
type Wire = { u: string; s: 't' | 'r' | 'i'; n?: number; k?: number[]; d?: 1; a?: number[] }

export type TypingPeer = {
  userId: string
  mode: 'typing' | 'recording'
  /** 0–12, roughly every 20 characters. */
  size: number
  rewriting: boolean
  /** Bumps once per remote keystroke, replayed with the sender's real spacing. */
  beat: number
  levels: number[]
  at: number
}

const FLUSH_MS = 300
const IDLE_MS = 4_000
const EXPIRE_MS = 6_000
const MAX_KEYS = 8
const ESSAY = 10

export const isEssay = (peer: TypingPeer) => peer.size >= ESSAY

/**
 * Typing presence for one chat. Sending and seeing are reciprocal: turn off
 * "Show when I'm typing" and you stop seeing other people's too.
 */
export function useTyping(conversationId: string, meId: string | undefined, allowed: boolean) {
  const [{ shareTyping }] = usePreferences()
  const status = useRealtimeStatus()
  const enabled = allowed && shareTyping && Boolean(meId) && status !== 'off'
  const [peers, setPeers] = useState<Record<string, TypingPeer>>({})
  const channelRef = useRef<ReturnType<NonNullable<ReturnType<typeof getEcho>>['private']> | null>(null)
  const timers = useRef<ReturnType<typeof setTimeout>[]>([])

  // Outgoing buffer, flushed on a short interval while active.
  const out = useRef({ keys: [] as number[], len: 0, deleted: 0, levels: [] as number[], mode: null as 't' | 'r' | null, lastAt: 0 })
  const flushTimer = useRef<ReturnType<typeof setInterval>>(undefined)

  const whisper = useCallback((wire: Omit<Wire, 'u'>) => {
    if (meId) channelRef.current?.whisper('typing', { u: meId, ...wire })
  }, [meId])

  const stopFlushing = useCallback(() => {
    clearInterval(flushTimer.current)
    flushTimer.current = undefined
  }, [])

  const stop = useCallback(() => {
    if (!out.current.mode) return
    out.current = { keys: [], len: 0, deleted: 0, levels: [], mode: null, lastAt: 0 }
    stopFlushing()
    whisper({ s: 'i' })
  }, [stopFlushing, whisper])

  const flush = useCallback(() => {
    const o = out.current
    if (Date.now() - o.lastAt > IDLE_MS) return stop()
    if (o.mode === 'r') {
      if (o.levels.length) whisper({ s: 'r', a: o.levels.splice(0).map((l) => Math.round(l * 100) / 100) })
      return
    }
    if (!o.keys.length) return
    const first = o.keys[0]
    whisper({
      s: 't',
      n: Math.min(12, Math.ceil(o.len / 20)),
      k: o.keys.slice(-MAX_KEYS).map((t) => t - first),
      ...(o.deleted >= 3 ? { d: 1 as const } : {}),
    })
    o.keys = []
    o.deleted = 0
  }, [stop, whisper])

  const ensureFlushing = useCallback(() => {
    if (!flushTimer.current) flushTimer.current = setInterval(flush, FLUSH_MS)
  }, [flush])

  /** Call from onChangeText. */
  const text = useCallback((next: string) => {
    if (!enabled) return
    const o = out.current
    if (!next.length) return stop()
    if (next.length < o.len) o.deleted += o.len - next.length
    o.len = next.length
    o.mode = 't'
    o.lastAt = Date.now()
    o.keys.push(o.lastAt)
    ensureFlushing()
  }, [enabled, ensureFlushing, stop])

  /** Call with 0–1 loudness samples while recording a voice note. */
  const level = useCallback((value: number) => {
    if (!enabled) return
    const o = out.current
    o.mode = 'r'
    o.lastAt = Date.now()
    o.levels.push(value)
    ensureFlushing()
  }, [enabled, ensureFlushing])

  const clear = useCallback((userId: string) => setPeers(({ [userId]: _gone, ...rest }) => rest), [])

  useEffect(() => {
    const echo = getEcho()
    if (!enabled || !echo) return
    const name = `typing.${conversationId}`
    const channel = echo.private(name)
    channelRef.current = channel

    channel.listenForWhisper('typing', (wire: Wire) => {
      if (wire.u === meId) return
      if (wire.s === 'i') return clear(wire.u)

      setPeers((all) => {
        const prev = all[wire.u]
        const peer: TypingPeer = {
          userId: wire.u,
          mode: wire.s === 'r' ? 'recording' : 'typing',
          size: wire.n ?? prev?.size ?? 1,
          rewriting: Boolean(wire.d),
          beat: prev?.beat ?? 0,
          levels: wire.s === 'r' ? [...(prev?.levels ?? []), ...(wire.a ?? [])].slice(-16) : [],
          at: Date.now(),
        }
        return { ...all, [wire.u]: peer }
      })

      // Replay keystrokes with their original spacing, one wire-flush behind.
      for (const offset of wire.k ?? []) {
        timers.current.push(setTimeout(() => setPeers((all) => (all[wire.u] ? { ...all, [wire.u]: { ...all[wire.u], beat: all[wire.u].beat + 1 } } : all)), offset))
      }
    })

    const sweep = setInterval(() => {
      const cutoff = Date.now() - EXPIRE_MS
      setPeers((all) => (Object.values(all).some((p) => p.at < cutoff) ? Object.fromEntries(Object.entries(all).filter(([, p]) => p.at >= cutoff)) : all))
    }, 1_000)

    return () => {
      stop()
      clearInterval(sweep)
      timers.current.forEach(clearTimeout)
      timers.current = []
      channelRef.current = null
      echo.leave(name)
      setPeers({})
    }
  }, [conversationId, enabled, meId, clear, stop])

  return { peers: Object.values(peers), text, level, stop, clear }
}
