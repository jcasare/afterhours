import * as Notifications from 'expo-notifications'
import { router, type Href } from 'expo-router'
import { useEffect } from 'react'
import { useSession } from '@/lib/session'
import { registerForPush } from './push'

/** Registers the push token once signed in, and opens the screen a tapped push points to. */
export function PushBridge() {
  const { status } = useSession()
  const lastResponse = Notifications.useLastNotificationResponse()

  useEffect(() => {
    if (status === 'signed-in') void registerForPush()
  }, [status])

  // Covers taps that launched the app from closed as well as taps while it was running.
  useEffect(() => {
    const url = lastResponse?.notification.request.content.data?.url
    if (status === 'signed-in' && typeof url === 'string' && url.startsWith('/')) {
      router.push(url as Href)
    }
  }, [lastResponse, status])

  return null
}
