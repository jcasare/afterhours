import type { ReactNode } from 'react'
import { View } from 'react-native'
import { Screen } from '@/components/Screen'
import { Text } from '@/components/ui/text'

/** Honest placeholder for tabs that are planned but not built yet. */
export function ComingSoon({ title, line, when, children }: { title: string; line: string; when: string; children?: ReactNode }) {
  return (
    <Screen>
      <Text className="text-fg-strong text-title font-extrabold tracking-tight">{title}</Text>
      <View className="bg-card gap-3 rounded-xl p-5">
        <Text className="text-primary font-mono-medium text-xs uppercase tracking-widest">{when}</Text>
        <Text className="text-fg text-lg">{line}</Text>
      </View>
      {children}
    </Screen>
  )
}
