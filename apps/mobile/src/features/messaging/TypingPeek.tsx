import type { Schemas } from '@afterhours/api-client'
import { useEffect, useRef } from 'react'
import { AppState, View } from 'react-native'
import Animated, {
  FadeIn,
  FadeOut,
  LinearTransition,
  SlideInDown,
  SlideOutDown,
  useAnimatedStyle,
  useReducedMotion,
  useSharedValue,
  withSequence,
  withSpring,
  withTiming,
} from 'react-native-reanimated'
import { Avatar } from '@/components/Avatar'
import { Text } from '@/components/ui/text'
import { haptics } from '@/lib/haptics'
import { isEssay, useSomeoneTyping, useTypingPeers, type TypingPeer, type TypingStore } from '@/features/realtime/typing'

const MIN_WIDTH = 64
const PER_STEP = 13
const DOTS = [0, 1, 2]

type Props = { store: TypingStore; members: Schemas['Author'][] }

/** Height the peek needs under the newest message. */
const PEEK_SPACE = 76

/**
 * The Peek: their sticker avatar slides up over the composer edge, holding a draft
 * bubble that stretches with their draft, dots that bounce to their real keystrokes,
 * and their live waveform while they record.
 */
export function TypingPeek({ store, members }: Props) {
  const peers = useTypingPeers(store)
  const had = useRef(false)
  const latest = peers[0]

  // One soft tap when someone starts, only while you're looking at the chat.
  useEffect(() => {
    if (latest && !had.current && AppState.currentState === 'active') haptics.selection()
    had.current = Boolean(latest)
  }, [latest])

  if (!latest) return null

  const faces = peers.slice(0, 3).map((p) => members.find((m) => m.id === p.userId))
  const who = faces[0]
  const label =
    latest.mode === 'recording' ? 'recording a voice note' : latest.rewriting ? 'rewriting…' : isEssay(latest) ? 'writing an essay 📜' : null

  return (
    // Tall enough for the spring's overshoot; the clip only hides it below the composer edge.
    <View pointerEvents="none" className="absolute bottom-0 left-0 right-0 h-36 overflow-hidden">
      <Animated.View
        entering={SlideInDown.springify().damping(17).stiffness(210).mass(0.8)}
        exiting={SlideOutDown.duration(160)}
        accessibilityLiveRegion="polite"
        accessibilityLabel={`${who?.display_name ?? 'Someone'} is ${latest.mode === 'recording' ? 'recording a voice note' : 'typing'}`}
        className="absolute bottom-0 left-4 flex-row items-end gap-2 pb-1"
      >
        <View className="flex-row">
          {faces.map((face, i) => (
            <View
              key={peers[i].userId}
              className="border-background rounded-pill border-[3px]"
              style={{ marginLeft: i ? -14 : 0, transform: [{ rotate: `${-8 + i * 6}deg` }], zIndex: 3 - i }}
            >
              <Avatar url={face?.avatar_url} name={face?.display_name} size="md" />
            </View>
          ))}
        </View>
        <View className="mb-3 gap-1">
          {label ? (
            <Animated.View entering={FadeIn} exiting={FadeOut} className="bg-highlight self-start rounded-pill px-2 py-0.5" style={{ transform: [{ rotate: '-2deg' }] }}>
              <Text className="text-xs font-bold text-black">{label}</Text>
            </Animated.View>
          ) : null}
          <DraftBubble peer={latest} store={store} />
        </View>
      </Animated.View>
    </View>
  )
}

function DraftBubble({ peer, store }: { peer: TypingPeer; store: TypingStore }) {
  const reduce = useReducedMotion()
  const width = useSharedValue(MIN_WIDTH)
  const squish = useSharedValue(1)

  useEffect(() => {
    const target = peer.mode === 'recording' ? MIN_WIDTH + 8 * PER_STEP : MIN_WIDTH + Math.max(0, peer.size - 1) * PER_STEP
    width.value = reduce ? target : withSpring(target, { damping: 14, stiffness: 160 })
  }, [peer.size, peer.mode, reduce, width])

  // Heavy deleting scrunches the bubble like a crumpled draft.
  useEffect(() => {
    if (peer.rewriting && !reduce) squish.value = withSequence(withTiming(0.82, { duration: 110 }), withSpring(1, { damping: 7 }))
  }, [peer.rewriting, reduce, squish])

  const style = useAnimatedStyle(() => ({ width: width.value, transform: [{ scaleX: squish.value }] }))

  return (
    <Animated.View style={style} className="bg-card h-11 flex-row items-center justify-center gap-1.5 overflow-hidden rounded-xl rounded-bl-sm px-3">
      {peer.mode === 'recording' ? <Waveform levels={peer.levels} /> : <BeatDots store={store} userId={peer.userId} />}
    </Animated.View>
  )
}

/**
 * Each remote keystroke bounces the next dot in turn, so the rhythm is theirs.
 * Driven straight from the store: no React render per keystroke.
 */
function BeatDots({ store, userId }: { store: TypingStore; userId: string }) {
  const reduce = useReducedMotion()
  const a = useSharedValue(0)
  const b = useSharedValue(0)
  const c = useSharedValue(0)
  const next = useRef(0)

  useEffect(() => {
    if (reduce) return
    const dots = [a, b, c]
    return store.onBeat((who) => {
      if (who !== userId) return
      const dot = dots[next.current++ % dots.length]
      dot.value = withSequence(withTiming(-6, { duration: 80 }), withSpring(0, { damping: 9, stiffness: 300 }))
    })
  }, [store, userId, reduce, a, b, c])

  const sa = useAnimatedStyle(() => ({ transform: [{ translateY: a.value }] }))
  const sb = useAnimatedStyle(() => ({ transform: [{ translateY: b.value }] }))
  const sc = useAnimatedStyle(() => ({ transform: [{ translateY: c.value }] }))

  return (
    <>
      {[sa, sb, sc].map((style, i) => (
        <Animated.View key={DOTS[i]} style={style} className="bg-muted-foreground size-2 rounded-pill" />
      ))}
    </>
  )
}

/** Opens room under the newest message while someone types, instead of jumping the list. */
export function TypingSpacer({ store }: { store: TypingStore }) {
  const active = useSomeoneTyping(store)
  const reduce = useReducedMotion()
  const height = useSharedValue(0)

  useEffect(() => {
    const target = active ? PEEK_SPACE : 0
    height.value = reduce ? target : withTiming(target, { duration: active ? 220 : 180 })
  }, [active, reduce, height])

  const style = useAnimatedStyle(() => ({ height: height.value }))
  return <Animated.View style={style} />
}

function Waveform({ levels }: { levels: number[] }) {
  const bars = levels.length ? levels.slice(-14) : [0.2]
  return (
    <View className="h-7 flex-row items-center gap-[3px]">
      {bars.map((level, i) => (
        <Animated.View
          key={i}
          layout={LinearTransition.duration(120)}
          className="bg-primary w-[3px] rounded-pill"
          style={{ height: 4 + Math.min(1, level) * 22, opacity: 0.45 + (i / bars.length) * 0.55 }}
        />
      ))}
    </View>
  )
}
