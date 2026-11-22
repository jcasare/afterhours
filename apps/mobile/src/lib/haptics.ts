import * as Haptics from 'expo-haptics'

// Fire-and-forget: devices without a haptic engine reject, and that is fine.
const run = (effect: Promise<void>) => void effect.catch(() => {})

export const haptics = {
  selection: () => run(Haptics.selectionAsync()),
  press: () => run(Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Light)),
  success: () => run(Haptics.notificationAsync(Haptics.NotificationFeedbackType.Success)),
  warning: () => run(Haptics.notificationAsync(Haptics.NotificationFeedbackType.Warning)),
}
