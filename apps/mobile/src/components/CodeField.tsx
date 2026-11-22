import { useRef, type ComponentRef } from 'react'
import { Pressable, TextInput, View } from 'react-native'
import { Text } from '@/components/ui/text'
import { cn } from '@/lib/utils'

const LENGTH = 6

/** One hidden input behind six boxes, so paste and SMS autofill work natively. */
export function CodeField({ value, onChange }: { value: string; onChange: (code: string) => void }) {
  const input = useRef<ComponentRef<typeof TextInput>>(null)

  return (
    <Pressable onPress={() => input.current?.focus()} accessibilityLabel="Verification code">
      <View className="flex-row justify-between gap-2">
        {Array.from({ length: LENGTH }, (_, i) => (
          <View
            key={i}
            className={cn(
              'bg-muted h-16 flex-1 items-center justify-center rounded-md',
              i === value.length && 'border-ring border-2',
            )}
          >
            <Text className="text-fg-strong font-mono-medium text-3xl">{value[i] ?? ''}</Text>
          </View>
        ))}
      </View>
      <TextInput
        ref={input}
        value={value}
        onChangeText={(text) => onChange(text.replace(/\D/g, '').slice(0, LENGTH))}
        keyboardType="number-pad"
        textContentType="oneTimeCode"
        autoComplete="sms-otp"
        maxLength={LENGTH}
        autoFocus
        className="absolute h-px w-px opacity-0"
      />
    </Pressable>
  )
}
