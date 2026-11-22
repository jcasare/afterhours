import { useCallback, useEffect, useRef, useState, useSyncExternalStore } from 'react'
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
  levels: number[]
}

const FLUSH_MS = 300
const IDLE_MS = 5_000
const EXPIRE_MS = 7_000
/** A stop has to hold this long before the peek leaves, so short pauses don't flicker. */
const LINGER_MS = 900
const MAX_KEYS = 8
const ESSAY = 10

export const isEssay = (peer: TypingPeer) => peer.size >= ESSAY

/**
 * Who is typing in one chat, kept outside React state so only the peek re-renders.
 * Keystroke beats go to listeners directly and never trigger a render.
 */
export class TypingStore {
  private peers = new Map<string, TypingPeer & { at: number }>()
  private snapshot: TypingPeer[] = []
  private listeners = new Set<() => void>()
  private beatListeners = new Set<(userId: string) => void>()
  private timers = new Set<ReturnType<typeof setTimeout>>()
  private leaving = new Map<string, ReturnType<typeof setTimeout>>()

  subscribe = (listener: () => void) => {
    this.listeners.add(listener)
    return () => void this.listeners.delete(listener)
  }

  onBeat = (listener: (userId: string) => void) => {
    this.beatListeners.add(listener)
    return () => void this.beatListeners.delete(listener)
  }

  getPeers = () => this.snapshot

  receive(wire: Wire) {
    if (wire.s === 'i') return this.leaveSoon(wire.u)
    this.cancelLeave(wire.u)

    const prev = this.peers.get(wire.u)
    const next: TypingPeer & { at: number } = {
      userId: wire.u,
      mode: wire.s === 'r' ? 'recording' : 'typing',
      size: wire.n ?? prev?.size ?? 1,
      rewriting: Boolean(wire.d),
      levels: wire.s === 'r' ? [...(prev?.levels ?? []), ...(wire.a ?? [])].slice(-16) : [],
      at: Date.now(),
    }
    this.peers.set(wire.u, next)

    // Only visible changes re-render; a fresh timestamp alone doesn't.
    const changed =
      !prev || prev.mode !== next.mode || prev.size !== next.size || prev.rewriting !== next.rewriting || next.mode === 'recording'
    if (changed) this.emit()

    // Replay keystrokes with their original spacing, one flush behind.
    for (const offset of wire.k ?? []) {
      const timer = setTimeout(() => {
        this.timers.delete(timer)
        this.beatListeners.forEach((l) => l(wire.u))
      }, offset)
      this.timers.add(timer)
    }
  }

  /** Their message arrived: the peek goes right away. */
  clear = (userId: string) => {
    this.cancelLeave(userId)
    if (this.peers.delete(userId)) this.emit()
  }

  sweep() {
    const cutoff = Date.now() - EXPIRE_MS
    let removed = false
    for (const [id, peer] of this.peers) if (peer.at < cutoff) removed = this.peers.delete(id) || removed
    if (removed) this.emit()
  }

  reset() {
    this.timers.forEach(clearTimeout)
    this.timers.clear()
    this.leaving.forEach(clearTimeout)
    this.leaving.clear()
    this.peers.clear()
    this.emit()
  }

  private leaveSoon(userId: string) {
    if (!this.peers.has(userId) || this.leaving.has(userId)) return
    this.leaving.set(
      userId,
      setTimeout(() => {
        this.leaving.delete(userId)
        this.clear(userId)
      }, LINGER_MS),
    )
  }

  private cancelLeave(userId: string) {
    const timer = this.leaving.get(userId)
    if (timer) clearTimeout(timer)
    this.leaving.delete(userId)
  }

  private emit() {
    this.snapshot = [...this.peers.values()].sort((a, b) => b.at - a.at).map(({ at: _at, ...peer }) => peer)
    this.listeners.forEach((l) => l())
  }
}

export const useTypingPeers = (store: TypingStore) => useSyncExternalStore(store.subscribe, store.getPeers)

/** Re-renders only when someone starts or everyone stops. */
export function useSomeoneTyping(store: TypingStore) {
  return useSyncExternalStore(store.subscribe, () => store.getPeers().length > 0)
}

/**
 * Typing presence for one chat. Sending and seeing are reciprocal: turn off
 * "Show when I'm typing" and you stop seeing other people's too.
 */
export function useTyping(conversationId: string, meId: string | undefined, allowed: boolean) {
  const [{ shareTyping }] = usePreferences()
  const status = useRealtimeStatus()
  const enabled = allowed && shareTyping && Boolean(meId) && status !== 'off'
  const [store] = useState(() => new TypingStore())
  const channelRef = useRef<ReturnType<NonNullable<ReturnType<typeof getEcho>>['private']> | null>(null)

  // Outgoing buffer, flushed on a short interval while active.
  const out = useRef({ keys: [] as number[], len: 0, deleted: 0, levels: [] as number[], mode: null as 't' | 'r' | null, lastAt: 0 })
  const flushTimer = useRef<ReturnType<typeof setInterval>>(undefined)

  const whisper = useCallback(
    (wire: Omit<Wire, 'u'>) => {
      if (meId) channelRef.current?.whisper('typing', { u: meId, ...wire })
    },
    [meId],
  )

  const stop = useCallback(() => {
    if (!out.current.mode) return
    out.current = { keys: [], len: 0, deleted: 0, levels: [], mode: null, lastAt: 0 }
    clearInterval(flushTimer.current)
    flushTimer.current = undefined
    whisper({ s: 'i' })
  }, [whisper])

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
  const text = useCallback(
    (next: string) => {
      if (!enabled) return
      const o = out.current
      if (!next.length) return stop()
      if (next.length < o.len) o.deleted += o.len - next.length
      o.len = next.length
      o.mode = 't'
      o.lastAt = Date.now()
      o.keys.push(o.lastAt)
      ensureFlushing()
    },
    [enabled, ensureFlushing, stop],
  )

  /** Call with 0–1 loudness samples while recording a voice note. */
  const level = useCallback(
    (value: number) => {
      if (!enabled) return
      const o = out.current
      o.mode = 'r'
      o.lastAt = Date.now()
      o.levels.push(value)
      ensureFlushing()
    },
    [enabled, ensureFlushing],
  )

  useEffect(() => {
    const echo = getEcho()
    if (!enabled || !echo) return
    const name = `typing.${conversationId}`
    const channel = echo.private(name)
    channelRef.current = channel
    channel.listenForWhisper('typing', (wire: Wire) => wire.u !== meId && store.receive(wire))
    const sweep = setInterval(() => store.sweep(), 1_000)

    return () => {
      stop()
      clearInterval(sweep)
      channelRef.current = null
      echo.leave(name)
      store.reset()
    }
  }, [conversationId, enabled, meId, stop, store])

  return { store, text, level, stop, clear: store.clear }
}
