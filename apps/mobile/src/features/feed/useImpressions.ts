import * as Crypto from 'expo-crypto'
import { useCallback, useEffect, useRef } from 'react'
import type { ViewToken } from '@shopify/flash-list'
import { AppState } from 'react-native'
import { api } from '@/lib/api'
import type { Post } from './types'

type Event = { post_id: string; event: 'impression'; surface: string; position: number }

const FLUSH_MS = 10_000
const MAX_BATCH = 50
const SESSION = Crypto.randomUUID()
const queue: Event[] = []
// Lists throw if this object changes between renders, so it is a module constant.
const VIEWABILITY = { itemVisiblePercentThreshold: 50, minimumViewTime: 500 }

function flush() {
  if (!queue.length) return
  const events = queue.splice(0, MAX_BATCH)
  // Signals are best-effort; a failed batch is dropped rather than retried.
  void api.POST('/interactions', { body: { session_id: SESSION, events } }).catch(() => undefined)
}

/** Logs each post the first time at least half of it is on screen, batched for the ranking engine. */
export function useImpressions(surface: string) {
  const seen = useRef(new Set<string>())
  const surfaceRef = useRef(surface)
  surfaceRef.current = surface

  useEffect(() => {
    const timer = setInterval(flush, FLUSH_MS)
    const sub = AppState.addEventListener('change', (state) => state !== 'active' && flush())
    return () => {
      clearInterval(timer)
      sub.remove()
      flush()
    }
  }, [])

  useEffect(() => {
    seen.current.clear()
  }, [surface])

  // Stable identity for the list's lifetime; the current surface is read from a ref.
  const onViewableItemsChanged = useCallback(({ viewableItems }: { viewableItems: ViewToken<Post>[] }) => {
    for (const { item, index, isViewable } of viewableItems) {
      if (!isViewable || !item || seen.current.has(item.id)) continue
      seen.current.add(item.id)
      queue.push({ post_id: item.id, event: 'impression', surface: surfaceRef.current, position: index ?? 0 })
    }
    if (queue.length >= MAX_BATCH) flush()
  }, [])

  return { onViewableItemsChanged, viewabilityConfig: VIEWABILITY }
}
