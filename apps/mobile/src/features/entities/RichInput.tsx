import { forwardRef, useMemo, type ComponentRef } from 'react'
import { Text, TextInput, type TextInputProps } from 'react-native'
import { segments } from './parse'

type Props = Omit<TextInputProps, 'value' | 'children'> & {
  value: string
  /** Colour for plain text. Nested Text doesn't inherit the input's colour on iOS, so it is set explicitly. */
  textClassName?: string
}

/**
 * A TextInput that colours #tags and @mentions as you type. The text is passed as styled
 * children instead of `value`, which both platforms support while keeping normal editing.
 */
export const RichInput = forwardRef<ComponentRef<typeof TextInput>, Props>(function RichInput(
  { value, textClassName = 'text-fg', ...props },
  ref,
) {
  const parts = useMemo(() => segments(value), [value])

  return (
    <TextInput ref={ref} {...props}>
      {parts.map((part, i) =>
        part.kind === 'text' ? (
          <Text key={i} className={textClassName}>
            {part.text}
          </Text>
        ) : (
          <Text key={i} className="text-primary font-semibold">
            {part.text}
          </Text>
        ),
      )}
    </TextInput>
  )
})
