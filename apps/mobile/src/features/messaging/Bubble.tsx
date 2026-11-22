import { Image } from 'expo-image'
import { memo } from 'react'
import { Pressable, View } from 'react-native'
import { withUniwind } from 'uniwind'
import { CirclePlay } from '@/components/icons'
import { Loader } from '@/components/Loader'
import { Text } from '@/components/ui/text'
import { RichText } from '@/features/entities/RichText'
import { emojiFor } from '@/features/feed/types'
import { VoicePlayer } from '@/features/voice/VoicePlayer'
import { cn } from '@/lib/utils'
import type { Message } from './api'

const PlayIcon = withUniwind(CirclePlay)
const MEDIA_WIDTH = 220

type Props = {
  message: Message
  showSender: boolean
  onLongPress: () => void
  onOpenMedia: () => void
  onRetry: () => void
}

export const Bubble = memo(function Bubble({ message, showSender, onLongPress, onOpenMedia, onRetry }: Props) {
  const mine = message.is_mine
  const media = message.media
  const aspect = media ? Math.min(Math.max(media.width / Math.max(media.height, 1), 0.6), 1.6) : 1

  return (
    <View className={cn('max-w-[80%] gap-1 px-4 py-0.5', mine ? 'self-end items-end' : 'self-start items-start')}>
      {showSender && !mine && message.sender ? <Text className="text-muted-foreground text-meta px-1 font-semibold">{message.sender.display_name}</Text> : null}

      <Pressable
        onLongPress={onLongPress}
        delayLongPress={250}
        accessibilityHint="Long press for reactions and options"
        className={cn('overflow-hidden rounded-xl', mine ? 'bg-primary rounded-br-sm' : 'bg-card rounded-bl-sm', message.pending === 'sending' && 'opacity-70')}
      >
        {message.reply_to ? (
          <View className={cn('mx-2 mt-2 rounded-md px-3 py-1.5', mine ? 'bg-black/10' : 'bg-muted')}>
            <Text className={cn('text-xs font-semibold', mine ? 'text-primary-foreground' : 'text-fg')}>{message.reply_to.sender_name ?? 'Reply'}</Text>
            <Text className={cn('text-xs', mine ? 'text-primary-foreground' : 'text-muted-foreground')} numberOfLines={1}>
              {message.reply_to.preview}
            </Text>
          </View>
        ) : null}

        {message.deleted ? (
          <Text className={cn('px-4 py-2.5 italic', mine ? 'text-primary-foreground' : 'text-muted-foreground')}>Message deleted</Text>
        ) : message.media_hidden ? (
          <Text className="text-muted-foreground px-4 py-2.5 italic">Accept to see this {message.type}</Text>
        ) : message.type === 'voice' ? (
          <View className="px-3 py-2">
            {media ? (
              <VoicePlayer media={media} onAccent={mine} />
            ) : (
              <View className="flex-row items-center gap-2 py-2">
                <Loader size="sm" dotClassName={mine ? 'bg-primary-foreground' : 'bg-primary'} label="Sending voice note" />
                <Text className={cn('text-meta', mine ? 'text-primary-foreground' : 'text-muted-foreground')}>Voice note</Text>
              </View>
            )}
          </View>
        ) : media || message.localMediaUri ? (
          <Pressable onPress={onOpenMedia} disabled={!media || (media.kind === 'video' && media.status !== 'ready')}>
            <Image
              source={media?.thumb_url ?? message.localMediaUri}
              style={{ width: MEDIA_WIDTH, aspectRatio: aspect }}
              contentFit="cover"
              transition={150}
              className="bg-muted"
            />
            {message.type === 'video' ? (
              <View className="absolute inset-0 items-center justify-center">
                {media?.status === 'ready' ? (
                  <PlayIcon size={48} strokeWidth={1.75} className="text-white" />
                ) : (
                  <View className="items-center gap-1 rounded-lg bg-black/55 px-3 py-2">
                    <Loader size="sm" dotClassName="bg-white" label="Processing video" />
                    <Text className="text-xs text-white">{message.pending ? 'Sending' : 'Processing'}</Text>
                  </View>
                )}
              </View>
            ) : null}
          </Pressable>
        ) : null}

        {message.body && !message.deleted ? (
          <RichText
            text={message.body}
            className={cn('text-message px-4 py-2.5', mine ? 'text-primary-foreground' : 'text-fg')}
            linkClassName={mine ? 'text-primary-foreground' : 'text-primary'}
          />
        ) : null}
      </Pressable>

      {message.reactions.length ? (
        <View className="bg-popover -mt-2 flex-row gap-1 rounded-pill px-2 py-0.5">
          {message.reactions.map((r) => (
            <Text key={r.type} className="text-sm">
              {emojiFor(r.type)}
              {r.count > 1 ? <Text className="text-muted-foreground text-xs"> {r.count}</Text> : null}
            </Text>
          ))}
        </View>
      ) : null}

      {message.pending === 'failed' ? (
        <Pressable onPress={onRetry} hitSlop={8}>
          <Text className="text-destructive text-xs font-semibold">Not sent. Tap to retry</Text>
        </Pressable>
      ) : null}
    </View>
  )
})
