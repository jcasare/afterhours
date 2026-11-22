import { router } from 'expo-router'
import { Pressable, View } from 'react-native'
import Animated, { FadeIn, FadeOut } from 'react-native-reanimated'
import { tokens } from '@afterhours/design-tokens'
import { LockKeyhole } from '@/components/icons'
import { Sticker } from '@/components/Sticker'
import { Text } from '@/components/ui/text'
import { haptics } from '@/lib/haptics'
import { usePreferences } from '@/lib/preferences'
import { useSession } from '@/lib/session'

const SNOOZE_MS = 7 * 24 * 60 * 60 * 1000

/** Temporary, snoozable suggestion to turn on 2-step. Waits until campus verification is done so banners never stack. */
export function SecurityNudge() {
  const { me } = useSession()
  const [{ securityNudgeUntil }, setPreferences] = usePreferences()

  if (!me || !me.is_campus_verified || me.security.two_step_enabled || Date.now() < securityNudgeUntil) return null

  return (
    <Animated.View entering={FadeIn.duration(tokens.duration.base)} exiting={FadeOut.duration(tokens.duration.fast)}>
      <Pressable
        accessibilityRole="button"
        onPress={() => router.push('/security')}
        className="bg-card flex-row items-center gap-3 rounded-lg p-4 active:opacity-90"
      >
        <Sticker icon={LockKeyhole} size="sm" />
        <View className="flex-1 gap-0.5">
          <Text className="text-fg-strong font-bold">SIM swap? Not today.</Text>
          <Text className="text-muted-foreground text-sm">Turn on 2-step so a stolen number can't get you. Takes a minute.</Text>
        </View>
        <Pressable
          accessibilityLabel="Remind me later"
          hitSlop={12}
          onPress={() => {
            haptics.selection()
            setPreferences({ securityNudgeUntil: Date.now() + SNOOZE_MS })
          }}
        >
          <Text className="text-muted-foreground text-sm font-semibold">Later</Text>
        </Pressable>
      </Pressable>
    </Animated.View>
  )
}
