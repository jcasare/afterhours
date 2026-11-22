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
import { isEssay, type TypingPeer } from '@/features/realtime/typing'

const MIN_WIDTH = 64
const PER_STEP = 13
const DOTS = [0, 1, 2]

type Props = { peers: TypingPeer[]; members: Schemas['Author'][] }

/**
 * The Peek: their sticker avatar slides up over the composer edge, holding a draft
 * bubble that stretches with their draft, dots that bounce to their real keystrokes,
 * and their live waveform while they record.
 */
export function TypingPeek({ peers, members }: Props) {
  const had = useRef(false)
  const latest = [...peers].sort((a, b) => b.at - a.at)[0]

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
    <View pointerEvents="none" className="absolute bottom-0 left-0 right-0 h-24 overflow-hidden px-4">
      <Animated.View
        entering={SlideInDown.springify().damping(11).stiffness(170)}
        exiting={SlideOutDown.duration(180)}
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
          <DraftBubble peer={latest} />
        </View>
      </Animated.View>
    </View>
  )
}

function DraftBubble({ peer }: { peer: TypingPeer }) {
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
      {peer.mode === 'recording' ? <Waveform levels={peer.levels} /> : DOTS.map((i) => <Dot key={i} index={i} beat={peer.beat} />)}
    </Animated.View>
  )
}

/** Each remote keystroke bounces the next dot in turn, so the rhythm is theirs. */
function Dot({ index, beat }: { index: number; beat: number }) {
  const reduce = useReducedMotion()
  const y = useSharedValue(0)

  useEffect(() => {
    if (beat === 0 || beat % DOTS.length !== index || reduce) return
    y.value = withSequence(withTiming(-7, { duration: 80 }), withSpring(0, { damping: 6, stiffness: 260 }))
  }, [beat, index, reduce, y])

  const style = useAnimatedStyle(() => ({ transform: [{ translateY: y.value }] }))
  return <Animated.View style={style} className="bg-muted-foreground size-2 rounded-pill" />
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
