import { RecordingPresets, requestRecordingPermissionsAsync, setAudioModeAsync, useAudioRecorder, useAudioRecorderState } from 'expo-audio'
import { useCallback, useEffect, useState } from 'react'
import { haptics } from '@/lib/haptics'

export const MAX_VOICE_SECONDS = 30

/** Records one voice note, stopping by itself at the cap. `stop` resolves to the file uri. */
export function useVoiceRecording(maxSeconds = MAX_VOICE_SECONDS) {
  const recorder = useAudioRecorder(RecordingPresets.HIGH_QUALITY)
  const state = useAudioRecorderState(recorder, 200)
  const [denied, setDenied] = useState(false)

  const start = useCallback(async () => {
    const permission = await requestRecordingPermissionsAsync()
    if (!permission.granted) {
      setDenied(true)
      return false
    }
    await setAudioModeAsync({ allowsRecording: true, playsInSilentMode: true })
    await recorder.prepareToRecordAsync()
    recorder.record()
    haptics.press()
    return true
  }, [recorder])

  const stop = useCallback(async (): Promise<string | null> => {
    if (!recorder.isRecording) return recorder.uri ?? null
    await recorder.stop()
    await setAudioModeAsync({ allowsRecording: false, playsInSilentMode: true })
    return recorder.uri ?? null
  }, [recorder])

  const cancel = useCallback(async () => {
    await stop()
    haptics.selection()
  }, [stop])

  // Hitting the cap stops the recording; the bar then offers Send.
  useEffect(() => {
    if (state.isRecording && state.durationMillis >= maxSeconds * 1000) void stop().then(() => haptics.warning())
  }, [state.isRecording, state.durationMillis, maxSeconds, stop])

  return { start, stop, cancel, recording: state.isRecording, durationMs: state.durationMillis, denied }
}

export const formatClock = (ms: number) => {
  const s = Math.max(0, Math.round(ms / 1000))
  return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`
}
