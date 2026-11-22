import { Text } from '@/components/ui/text'

export function FieldError({ message }: { message?: string | null }) {
  if (!message) return null
  return (
    <Text accessibilityRole="alert" className="text-destructive text-sm">
      {message}
    </Text>
  )
}
