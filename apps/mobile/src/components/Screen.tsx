import type { PropsWithChildren, ReactNode } from 'react'
import { KeyboardAvoidingView, Platform, ScrollView, View } from 'react-native'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { cn } from '@/lib/utils'

type Props = PropsWithChildren<{ footer?: ReactNode; className?: string }>

/** Standard screen: safe areas, keyboard-aware, with an optional pinned footer for the primary action. */
export function Screen({ children, footer, className }: Props) {
  const insets = useSafeAreaInsets()

  return (
    <KeyboardAvoidingView className="bg-background flex-1" behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <ScrollView
        keyboardShouldPersistTaps="handled"
        contentContainerStyle={{ flexGrow: 1, paddingTop: insets.top + 24, paddingBottom: 24 }}
      >
        <View className={cn('flex-1 gap-6 px-5', className)}>{children}</View>
      </ScrollView>
      {footer ? <View style={{ paddingBottom: insets.bottom + 16 }} className="gap-3 px-5 pt-2">{footer}</View> : null}
    </KeyboardAvoidingView>
  )
}
