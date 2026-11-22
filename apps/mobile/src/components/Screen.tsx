import { useRef, useState, type PropsWithChildren, type ReactNode } from 'react'
import { KeyboardAvoidingView, Platform, ScrollView, View, type NativeScrollEvent, type NativeSyntheticEvent } from 'react-native'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { cn } from '@/lib/utils'

type Props = PropsWithChildren<{ footer?: ReactNode; className?: string }>

/** Standard screen: safe areas, keyboard-aware, with an optional pinned footer for the primary action. */
export function Screen({ children, footer, className }: Props) {
  const insets = useSafeAreaInsets()
  // A hairline over the footer while content continues beneath it, so the cut reads as scrollable.
  const [hiddenBelow, setHiddenBelow] = useState(false)
  const size = useRef({ view: 0, content: 0, offset: 0 })

  const measure = () => {
    const { view, content, offset } = size.current
    const next = view > 0 && offset + view < content - 1
    setHiddenBelow((prev) => (prev === next ? prev : next))
  }
  const onScroll = ({ nativeEvent: e }: NativeSyntheticEvent<NativeScrollEvent>) => {
    size.current = { view: e.layoutMeasurement.height, content: e.contentSize.height, offset: e.contentOffset.y }
    measure()
  }

  return (
    <KeyboardAvoidingView className="bg-background flex-1" behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <ScrollView
        keyboardShouldPersistTaps="handled"
        contentContainerStyle={{ flexGrow: 1, paddingTop: insets.top + 24, paddingBottom: 24 }}
        onScroll={footer ? onScroll : undefined}
        onLayout={footer ? (e) => ((size.current.view = e.nativeEvent.layout.height), measure()) : undefined}
        onContentSizeChange={footer ? (_w, h) => ((size.current.content = h), measure()) : undefined}
        scrollEventThrottle={32}
      >
        <View className={cn('flex-1 gap-6 px-5', className)}>{children}</View>
      </ScrollView>
      {footer ? (
        <View
          style={{ paddingBottom: insets.bottom + 16 }}
          className={cn('bg-background gap-3 border-t px-5 pt-3', hiddenBelow ? 'border-border' : 'border-transparent')}
        >
          {footer}
        </View>
      ) : null}
    </KeyboardAvoidingView>
  )
}
