import Constants from 'expo-constants'
import * as Notifications from 'expo-notifications'
import { Platform } from 'react-native'
import { api, expectOk } from '@/lib/api'

// Show pushes as banners while the app is open too; the badge tracks unread activity.
Notifications.setNotificationHandler({
  handleNotification: async () => ({
    shouldShowBanner: true,
    shouldShowList: true,
    shouldPlaySound: false,
    shouldSetBadge: true,
  }),
})

export type PushStatus = 'granted' | 'denied' | 'undetermined'

export async function pushStatus(): Promise<PushStatus> {
  const { status } = await Notifications.getPermissionsAsync()
  return status
}

/** Registers this device's Expo token with the API. Quietly does nothing without permission or an EAS project. */
export async function registerForPush(): Promise<boolean> {
  if ((await pushStatus()) !== 'granted') return false

  const projectId = Constants.expoConfig?.extra?.eas?.projectId ?? Constants.easConfig?.projectId
  if (!projectId) return false

  if (Platform.OS === 'android') {
    await Notifications.setNotificationChannelAsync('default', {
      name: 'Activity',
      importance: Notifications.AndroidImportance.HIGH,
    })
  }

  try {
    const { data: token } = await Notifications.getExpoPushTokenAsync({ projectId })
    await expectOk(api.PUT('/me/push-token', { body: { token, platform: Platform.OS === 'ios' ? 'ios' : 'android' } }))
    return true
  } catch {
    // Expo Go on Android cannot receive pushes; a development build can.
    return false
  }
}

/** Asks only when it makes sense (Activity, or after a first post), never during onboarding. */
export async function askForPush(): Promise<PushStatus> {
  const current = await pushStatus()
  if (current !== 'undetermined') return current

  const { status } = await Notifications.requestPermissionsAsync()
  if (status === 'granted') await registerForPush()
  return status
}

export async function unregisterPush() {
  await expectOk(api.DELETE('/me/push-token')).catch(() => undefined)
  await Notifications.setBadgeCountAsync(0).catch(() => undefined)
}
