import type { Schemas } from '@afterhours/api-client'
import { router } from 'expo-router'
import { Pressable, View } from 'react-native'
import { withUniwind } from 'uniwind'
import { Chip } from '@/components/Chip'
import { X } from '@/components/icons'
import { Skeleton } from '@/components/Loader'
import { Screen } from '@/components/Screen'
import { Switch } from '@/components/ui/switch'
import { Tap } from '@/components/Tap'
import { Text } from '@/components/ui/text'
import { useNotificationSettings, useUpdateNotificationSettings } from '@/features/notifications/api'
import { haptics } from '@/lib/haptics'

type Settings = Schemas['NotificationSettings']
const CloseIcon = withUniwind(X)

const TOGGLES: { key: keyof Settings; label: string; hint: string }[] = [
  { key: 'push_reactions', label: 'Reactions', hint: 'Someone 🔥 your post' },
  { key: 'push_comments', label: 'Comments', hint: 'Someone comments on your post' },
  { key: 'push_replies', label: 'Replies', hint: 'Someone replies to your comment' },
  { key: 'push_follows', label: 'New followers', hint: 'Someone follows you' },
  { key: 'push_mentions', label: 'Mentions', hint: 'Someone tags you with @' },
  { key: 'push_messages', label: 'Messages', hint: 'New chats and message requests' },
]

const hourLabel = (h: number) => (h === 0 ? '12am' : h < 12 ? `${h}am` : h === 12 ? '12pm' : `${h - 12}pm`)

export default function NotificationSettingsScreen() {
  const settings = useNotificationSettings()
  const update = useUpdateNotificationSettings()
  const s = settings.data

  const set = (patch: Settings) => {
    haptics.selection()
    update.mutate(patch)
  }

  return (
    <Screen>
      <View className="-ml-2 flex-row items-center gap-1">
        <Tap accessibilityLabel="Close" hitSlop={12} onPress={() => router.back()} className="size-11 items-center justify-center">
          <CloseIcon size={24} className="text-fg" />
        </Tap>
        <Text className="text-fg-strong text-lg font-bold">Notifications</Text>
      </View>

      {!s ? (
        <Skeleton className="h-64 w-full rounded-xl" />
      ) : (
        <>
          <View className="bg-card gap-4 rounded-xl p-4">
            <Text className="text-muted-foreground text-sm font-semibold uppercase tracking-widest">Push me about</Text>
            {TOGGLES.map((t) => (
              <View key={t.key} className="flex-row items-center justify-between gap-4">
                <View className="flex-1">
                  <Text className="text-fg-strong font-semibold">{t.label}</Text>
                  <Text className="text-muted-foreground text-sm">{t.hint}</Text>
                </View>
                <Switch checked={Boolean(s[t.key])} onCheckedChange={(v) => set({ [t.key]: v })} />
              </View>
            ))}
          </View>

          <View className="bg-card gap-4 rounded-xl p-4">
            <View className="flex-row items-center justify-between gap-4">
              <View className="flex-1">
                <Text className="text-fg-strong font-semibold">Quiet hours</Text>
                <Text className="text-muted-foreground text-sm">
                  No pushes from {hourLabel(s.quiet_start ?? 22)} to {hourLabel(s.quiet_end ?? 7)}. Activity still waits for you.
                </Text>
              </View>
              <Switch checked={Boolean(s.quiet_hours)} onCheckedChange={(v) => set({ quiet_hours: v })} />
            </View>
            {s.quiet_hours ? (
              <>
                <Text className="text-fg text-sm">From</Text>
                <View className="flex-row flex-wrap gap-2">
                  {[21, 22, 23, 0].map((h) => (
                    <Chip key={h} label={hourLabel(h)} selected={s.quiet_start === h} onPress={() => set({ quiet_start: h })} />
                  ))}
                </View>
                <Text className="text-fg text-sm">Until</Text>
                <View className="flex-row flex-wrap gap-2">
                  {[6, 7, 8, 9].map((h) => (
                    <Chip key={h} label={hourLabel(h)} selected={s.quiet_end === h} onPress={() => set({ quiet_end: h })} />
                  ))}
                </View>
              </>
            ) : null}
          </View>
          <Text className="text-fg-dimmed text-xs">We also cap pushes per day and group bursts, so a viral post won't blow up your phone.</Text>
        </>
      )}
    </Screen>
  )
}
