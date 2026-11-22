import { useState } from 'react'
import { errorMessage, uploadImage, type UploadPurpose } from '@/lib/api'
import { useVoiceRecording } from './useVoiceRecording'

/** Record → stop → upload as a voice note. `send` resolves to the uploaded media id. */
export function useSendVoice(purpose: Extract<UploadPurpose, 'comment' | 'message'>) {
  const voice = useVoiceRecording()
  const [active, setActive] = useState(false)
  const [sending, setSending] = useState(false)
  const [error, setError] = useState<string | null>(null)

  return {
    ...voice,
    active,
    sending,
    error,
    begin: async () => {
      setError(null)
      if (await voice.start()) setActive(true)
      else setError('Allow microphone access in Settings to send voice notes.')
    },
    discard: async () => {
      await voice.cancel()
      setActive(false)
    },
    send: async (): Promise<string | null> => {
      setSending(true)
      try {
        const uri = await voice.stop()
        if (!uri) return null
        const media = await uploadImage({ uri, name: 'voice.m4a' }, purpose, 'audio')
        setActive(false)
        return media.id
      } catch (e) {
        setError(errorMessage(e, 'file'))
        return null
      } finally {
        setSending(false)
      }
    },
  }
}
