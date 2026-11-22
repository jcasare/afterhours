import { Pressable, ScrollView, View } from 'react-native'
import Animated, { FadeIn, FadeOut } from 'react-native-reanimated'
import { tokens } from '@afterhours/design-tokens'
import { Avatar } from '@/components/Avatar'
import { Text } from '@/components/ui/text'
import { haptics } from '@/lib/haptics'
import type { Suggestion } from './useAutocomplete'

/** Horizontal strip of @people or #tags above the keyboard. */
export function SuggestionBar({ items, onPick }: { items: Suggestion[]; onPick: (s: Suggestion) => void }) {
  if (!items.length) return null

  return (
    <Animated.View entering={FadeIn.duration(tokens.duration.fast)} exiting={FadeOut.duration(tokens.duration.fast)}>
      <ScrollView horizontal keyboardShouldPersistTaps="always" showsHorizontalScrollIndicator={false} contentContainerClassName="gap-2 px-1 py-1">
        {items.map((s) => (
          <Pressable
            key={s.key}
            accessibilityRole="button"
            onPress={() => {
              haptics.selection()
              onPick(s)
            }}
            className="bg-card active:bg-accent flex-row items-center gap-2 rounded-pill py-1.5 pl-1.5 pr-4"
          >
            {s.kind === 'person' ? (
              <Avatar url={s.avatar} name={s.title} size="sm" />
            ) : (
              <View className="bg-primary size-8 items-center justify-center rounded-pill">
                <Text className="text-primary-foreground font-bold">#</Text>
              </View>
            )}
            <View>
              <Text className="text-fg-strong text-sm font-semibold">{s.title}</Text>
              <Text className="text-muted-foreground text-xs">{s.subtitle}</Text>
            </View>
          </Pressable>
        ))}
      </ScrollView>
    </Animated.View>
  )
}
