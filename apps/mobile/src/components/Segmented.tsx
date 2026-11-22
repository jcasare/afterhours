import { Pressable, View } from 'react-native'
import { Text } from '@/components/ui/text'
import { haptics } from '@/lib/haptics'
import { cn } from '@/lib/utils'

type Option<T extends string> = { value: T; label: string }

export function Segmented<T extends string>({
  options,
  value,
  onChange,
}: {
  options: Option<T>[]
  value: T
  onChange: (value: T) => void
}) {
  return (
    <View className="bg-muted flex-row rounded-lg p-1" accessibilityRole="tablist">
      {options.map((option) => {
        const active = option.value === value
        return (
          <Pressable
            key={option.value}
            accessibilityRole="tab"
            accessibilityState={{ selected: active }}
            onPress={() => {
              if (!active) haptics.selection()
              onChange(option.value)
            }}
            className={cn('h-11 flex-1 items-center justify-center rounded-md', active && 'bg-background')}
          >
            <Text className={cn('text-sm font-semibold', active ? 'text-fg-strong' : 'text-muted-foreground')}>
              {option.label}
            </Text>
          </Pressable>
        )
      })}
    </View>
  )
}
