import { router } from 'expo-router'
import { useMemo } from 'react'
import { Text } from '@/components/ui/text'
import { cn } from '@/lib/utils'
import { openLink } from './links'
import { segments } from './parse'

type Props = {
  text: string
  /** Only these usernames link; anything else typed with @ stays plain text. */
  mentions?: { username: string }[]
  className?: string
  /** Colour for links, tags and mentions. Chat bubbles on the accent colour override it. */
  linkClassName?: string
}

/** User text with tappable links, #tags and verified @mentions. */
export function RichText({ text, mentions = [], className, linkClassName = 'text-primary' }: Props) {
  const linkable = useMemo(() => new Set(mentions.map((m) => m.username.toLowerCase())), [mentions])
  const parts = useMemo(() => segments(text), [text])

  return (
    <Text className={className}>
      {parts.map((part, i) => {
        if (part.kind === 'url') {
          return (
            <Text key={i} accessibilityRole="link" accessibilityHint={part.href} className={cn(linkClassName, 'underline')} onPress={() => void openLink(part.href)}>
              {part.display}
            </Text>
          )
        }
        if (part.kind === 'hashtag') {
          return (
            <Text key={i} accessibilityRole="link" className={cn(linkClassName, 'font-semibold')} onPress={() => router.push({ pathname: '/tag/[tag]', params: { tag: part.tag } })}>
              {part.text}
            </Text>
          )
        }
        if (part.kind === 'mention' && linkable.has(part.username)) {
          return (
            <Text key={i} accessibilityRole="link" className={cn(linkClassName, 'font-semibold')} onPress={() => router.push({ pathname: '/u/[username]', params: { username: part.username } })}>
              {part.text}
            </Text>
          )
        }
        return part.text
      })}
    </Text>
  )
}
