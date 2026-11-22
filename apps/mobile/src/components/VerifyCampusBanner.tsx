import { router } from 'expo-router'
import { Pressable, View } from 'react-native'
import { Text } from '@/components/ui/text'
import { useSession } from '@/lib/session'

/** Nudge instead of a gate: unverified students can browse, verified ones can post. */
export function VerifyCampusBanner() {
  const { me } = useSession()
  if (!me || me.is_campus_verified) return null

  return (
    <Pressable
      accessibilityRole="button"
      onPress={() => router.push('/verify-campus')}
      className="bg-highlight flex-row items-center gap-3 rounded-lg p-4 active:opacity-90"
    >
      <View className="flex-1 gap-0.5">
        <Text className="text-on-highlight font-bold">Verify you're at {me.campus?.short_name ?? 'your campus'}</Text>
        <Text className="text-on-highlight text-sm">Unlock posting, clubs and events with your student email.</Text>
      </View>
      <Text className="text-on-highlight text-xl font-bold">→</Text>
    </Pressable>
  )
}
