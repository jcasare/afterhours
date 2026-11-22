import { router } from 'expo-router'
import { useMemo } from 'react'
import { Text } from '@/components/ui/text'
import { cn } from '@/lib/utils'
import { segments } from './parse'

type Props = {
  text: string
  /** Only these usernames link; anything else typed with @ stays plain text. */
  mentions?: { username: string }[]
  className?: string
}

/** Post and comment text with tappable #tags and verified @mentions. */
export function RichText({ text, mentions = [], className }: Props) {
  const linkable = useMemo(() => new Set(mentions.map((m) => m.username.toLowerCase())), [mentions])
  const parts = useMemo(() => segments(text), [text])

  return (
    <Text className={className}>
      {parts.map((part, i) =>
        part.kind === 'hashtag' ? (
          <Text
            key={i}
            accessibilityRole="link"
            className={cn('text-primary font-semibold')}
            onPress={() => router.push({ pathname: '/tag/[tag]', params: { tag: part.tag } })}
          >
            {part.text}
          </Text>
        ) : part.kind === 'mention' && linkable.has(part.username) ? (
          <Text
            key={i}
            accessibilityRole="link"
            className="text-primary font-semibold"
            onPress={() => router.push({ pathname: '/u/[username]', params: { username: part.username } })}
          >
            {part.text}
          </Text>
        ) : (
          part.text
        ),
      )}
    </Text>
  )
}
