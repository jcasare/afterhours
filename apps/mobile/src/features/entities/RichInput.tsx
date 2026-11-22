import { tokens } from '@afterhours/design-tokens'
import { forwardRef, useMemo, type ComponentRef } from 'react'
import { Text, TextInput, type TextInputProps } from 'react-native'
import { useUniwind } from 'uniwind'
import { segments } from './parse'

type Props = Omit<TextInputProps, 'value' | 'children'> & { value: string }

/**
 * A TextInput that colours links, #tags and @mentions as you type. The text is passed as styled
 * children instead of `value`. Inside an iOS input, nested Text ignores class-based colour, so the
 * theme colours are applied as plain styles from the tokens.
 */
export const RichInput = forwardRef<ComponentRef<typeof TextInput>, Props>(function RichInput({ value, ...props }, ref) {
  const { theme } = useUniwind()
  const colors = tokens.themes[theme === 'light' ? 'light' : 'dark']
  const parts = useMemo(() => segments(value), [value])

  return (
    <TextInput ref={ref} {...props}>
      {parts.map((part, i) =>
        part.kind === 'text' ? (
          <Text key={i} style={{ color: colors.fg }}>
            {part.text}
          </Text>
        ) : (
          <Text
            key={i}
            style={{
              color: colors.primary,
              fontFamily: tokens.fonts.sans.semibold,
              textDecorationLine: part.kind === 'url' ? 'underline' : 'none',
            }}
          >
            {part.text}
          </Text>
        ),
      )}
    </TextInput>
  )
})
