import { useEffect } from 'react'
import { Pressable, View } from 'react-native'
import Animated, { ReduceMotion, useAnimatedStyle, useSharedValue, withRepeat, withTiming } from 'react-native-reanimated'
import { withUniwind } from 'uniwind'
import { Send, X } from '@/components/icons'
import { Loader } from '@/components/Loader'
import { Text } from '@/components/ui/text'
import { formatClock, MAX_VOICE_SECONDS } from './useVoiceRecording'

const CancelIcon = withUniwind(X)
const SendIcon = withUniwind(Send)

type Props = { durationMs: number; recording: boolean; sending: boolean; onCancel: () => void; onSend: () => void }

/** Replaces the text box while recording: pulsing dot, timer against the cap, cancel and send. */
export function RecordingBar({ durationMs, recording, sending, onCancel, onSend }: Props) {
  const pulse = useSharedValue(1)
  useEffect(() => {
    pulse.value = withRepeat(withTiming(0.3, { duration: 600, reduceMotion: ReduceMotion.System }), -1, true)
  }, [pulse])
  const dot = useAnimatedStyle(() => ({ opacity: pulse.value }))
  const nearCap = durationMs >= (MAX_VOICE_SECONDS - 5) * 1000

  return (
    <View className="flex-row items-center gap-2">
      <Pressable accessibilityLabel="Discard recording" onPress={onCancel} disabled={sending} className="size-12 items-center justify-center rounded-pill active:bg-accent">
        <CancelIcon size={22} className="text-fg" />
      </Pressable>
      <View className="bg-muted h-12 flex-1 flex-row items-center gap-3 rounded-xl px-4">
        {recording ? <Animated.View style={dot} className="bg-destructive size-2.5 rounded-pill" /> : null}
        <Text className={nearCap ? 'text-warning font-mono-medium' : 'text-fg font-mono-medium'}>
          {formatClock(durationMs)} <Text className="text-fg-dimmed font-mono">/ {formatClock(MAX_VOICE_SECONDS * 1000)}</Text>
        </Text>
        <Text className="text-muted-foreground text-meta flex-1 text-right">{recording ? 'Recording…' : 'Ready to send'}</Text>
      </View>
      <Pressable accessibilityLabel="Send voice note" onPress={onSend} disabled={sending} className="bg-primary size-12 items-center justify-center rounded-pill">
        {sending ? <Loader size="sm" dotClassName="bg-primary-foreground" /> : <SendIcon size={20} className="text-primary-foreground" />}
      </Pressable>
    </View>
  )
}
