import type { Schemas } from '@afterhours/api-client'
import { setAudioModeAsync, useAudioPlayer, useAudioPlayerStatus } from 'expo-audio'
import { useState } from 'react'
import { Pressable, View } from 'react-native'
import { withUniwind } from 'uniwind'
import { Pause, Play } from '@/components/icons'
import { Text } from '@/components/ui/text'
import { haptics } from '@/lib/haptics'
import { cn } from '@/lib/utils'
import { formatClock } from './useVoiceRecording'

const PlayIcon = withUniwind(Play)
const PauseIcon = withUniwind(Pause)
const SPEEDS = [1, 1.5, 2] as const

type Props = { media: Schemas['Media']; onAccent?: boolean }

/** Play, a waveform that fills as it plays, time left, and 1x / 1.5x / 2x. Plays with the phone on silent. */
export function VoicePlayer({ media, onAccent = false }: Props) {
  const player = useAudioPlayer(media.url ?? undefined)
  const status = useAudioPlayerStatus(player)
  const [speed, setSpeed] = useState<(typeof SPEEDS)[number]>(1)

  const duration = (status.duration || (media.duration_ms ?? 0) / 1000) * 1000
  const progress = duration ? Math.min(1, (status.currentTime * 1000) / duration) : 0
  const bars = media.waveform?.length ? media.waveform : Array.from({ length: 32 }, () => 0.3)
  const ink = onAccent ? 'bg-primary-foreground' : 'bg-primary'
  const dim = onAccent ? 'bg-primary-foreground/35' : 'bg-fg-dimmed/40'

  const toggle = async () => {
    haptics.selection()
    if (status.playing) return player.pause()
    await setAudioModeAsync({ playsInSilentMode: true, allowsRecording: false })
    if (status.didJustFinish || progress >= 1) await player.seekTo(0)
    player.play()
  }

  const cycleSpeed = () => {
    const next = SPEEDS[(SPEEDS.indexOf(speed) + 1) % SPEEDS.length]
    setSpeed(next)
    player.setPlaybackRate(next)
  }

  return (
    <View className="flex-row items-center gap-3 py-1" style={{ minWidth: 220 }}>
      <Pressable
        accessibilityRole="button"
        accessibilityLabel={status.playing ? 'Pause voice note' : 'Play voice note'}
        onPress={() => void toggle()}
        className={cn('size-10 items-center justify-center rounded-pill', onAccent ? 'bg-primary-foreground' : 'bg-primary')}
      >
        {status.playing ? (
          <PauseIcon size={18} strokeWidth={2.5} className={onAccent ? 'text-primary' : 'text-primary-foreground'} />
        ) : (
          <PlayIcon size={18} strokeWidth={2.5} className={onAccent ? 'text-primary' : 'text-primary-foreground'} />
        )}
      </Pressable>

      <View className="h-8 flex-1 flex-row items-center gap-[2px]" accessibilityElementsHidden>
        {bars.map((level, i) => (
          <View key={i} className={cn('flex-1 rounded-pill', i / bars.length <= progress ? ink : dim)} style={{ height: `${Math.max(12, level * 100)}%` }} />
        ))}
      </View>

      <View className="items-end gap-0.5">
        <Text className={cn('font-mono-medium text-meta', onAccent ? 'text-primary-foreground' : 'text-muted-foreground')}>
          {formatClock(status.playing || progress > 0 ? duration - status.currentTime * 1000 : duration)}
        </Text>
        <Pressable accessibilityLabel={`Playback speed ${speed}x`} hitSlop={8} onPress={cycleSpeed}>
          <Text className={cn('text-meta font-bold', onAccent ? 'text-primary-foreground' : 'text-primary')}>{speed}×</Text>
        </Pressable>
      </View>
    </View>
  )
}
