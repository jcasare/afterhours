import { Pressable } from 'react-native'
import { Text } from '@/components/ui/text'
import { haptics } from '@/lib/haptics'
import { cn } from '@/lib/utils'

export function Chip({ label, selected, onPress }: { label: string; selected?: boolean; onPress: () => void }) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ selected }}
      onPress={() => {
        haptics.selection()
        onPress()
      }}
      className={cn(
        'h-11 items-center justify-center rounded-pill px-4',
        selected ? 'bg-primary' : 'bg-muted active:bg-accent',
      )}
    >
      <Text className={cn('text-sm font-semibold', selected ? 'text-primary-foreground' : 'text-fg')}>{label}</Text>
    </Pressable>
  )
}
