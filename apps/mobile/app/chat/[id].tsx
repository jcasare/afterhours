import type { Schemas } from '@afterhours/api-client'
import { FlashList, type FlashListRef } from '@shopify/flash-list'
import * as Clipboard from 'expo-clipboard'
import { router, useLocalSearchParams } from 'expo-router'
import { useEffect, useMemo, useRef, useState } from 'react'
import { KeyboardAvoidingView, Platform, Pressable, TextInput, View } from 'react-native'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { withUniwind } from 'uniwind'
import { Avatar } from '@/components/Avatar'
import { FieldError } from '@/components/FieldError'
import { Ellipsis, ImagePlus, Mic, Send, X } from '@/components/icons'
import { Loader } from '@/components/Loader'
import { Sheet, SheetItem } from '@/components/Sheet'
import { Button } from '@/components/ui/button'
import { Tap } from '@/components/Tap'
import { Text } from '@/components/ui/text'
import { useReport } from '@/features/feed/api'
import { REACTIONS, REPORT_REASONS } from '@/features/feed/types'
import { pickChatMedia, prepareChatMedia, type PickedMedia } from '@/features/media/prepare'
import {
  newClientId,
  useChatActions,
  useConversation,
  useMarkChatRead,
  useMessages,
  useSendMessage,
  type Message,
} from '@/features/messaging/api'
import { Bubble } from '@/features/messaging/Bubble'
import { MediaViewer } from '@/features/messaging/MediaViewer'
import { TypingPeek, TypingSpacer } from '@/features/messaging/TypingPeek'
import { useTyping } from '@/features/realtime/typing'
import { RecordingBar } from '@/features/voice/RecordingBar'
import { useSendVoice } from '@/features/voice/useSendVoice'
import { errorMessage, uploadImage } from '@/lib/api'
import { haptics } from '@/lib/haptics'
import { useSession } from '@/lib/session'
import { cn } from '@/lib/utils'

const CloseIcon = withUniwind(X)
const MoreIcon = withUniwind(Ellipsis)
const SendIcon = withUniwind(Send)
const AttachIcon = withUniwind(ImagePlus)
const MicIcon = withUniwind(Mic)

export default function Chat() {
  const { id } = useLocalSearchParams<{ id: string }>()
  const insets = useSafeAreaInsets()
  const { me } = useSession()
  const voice = useSendVoice('message')
  const conversation = useConversation(id)
  // Their message landing ends their typing peek straight away.
  const clearTyping = useRef<(userId: string) => void>(() => {})
  const messages = useMessages(id, (_event, { sender_id }) => clearTyping.current(sender_id))
  const send = useSendMessage(id)
  const { mutate: markRead } = useMarkChatRead(id)
  const actions = useChatActions(id)
  const [body, setBody] = useState('')
  const [replyTo, setReplyTo] = useState<Message | null>(null)
  const [selected, setSelected] = useState<Message | null>(null)
  const [viewing, setViewing] = useState<Schemas['Media'] | null>(null)
  const [menu, setMenu] = useState(false)
  const [uploading, setUploading] = useState(false)
  const [uploadError, setUploadError] = useState<string | null>(null)

  const sendVoice = async () => {
    const mediaId = await voice.send()
    if (!mediaId) return
    dispatch({ clientId: newClientId(), out: { type: 'voice', mediaId, replyTo } })
    setReplyTo(null)
  }
  // Outgoing payloads kept for retries, keyed by client id.
  const outbox = useRef(new Map<string, Parameters<typeof send.mutate>[0]>())

  const list = useMemo(() => messages.data?.pages.flatMap((p) => p.data) ?? [], [messages.data])
  const c = conversation.data
  const isRequest = c?.state === 'requested'
  const typing = useTyping(id, me?.id, c?.state === 'active')
  clearTyping.current = typing.clear

  // While recording, stream loudness only; stopping ends the peek on their side.
  useEffect(() => {
    if (voice.recording) typing.level(voice.level)
  }, [voice.recording, voice.level, typing.level])
  useEffect(() => {
    if (!voice.active) typing.stop()
  }, [voice.active, typing.stop])
  const lastSeen = useRef<string | null>(null)

  // Mark read up to the newest message from someone else, once per new message.
  const newestTheirs = list.find((m) => !m.is_mine && !m.pending)?.id
  useEffect(() => {
    if (newestTheirs && newestTheirs !== lastSeen.current && !isRequest) {
      lastSeen.current = newestTheirs
      markRead(newestTheirs)
    }
  }, [newestTheirs, isRequest, markRead])

  const listRef = useRef<FlashListRef<Message>>(null)

  const dispatch = (payload: Parameters<typeof send.mutate>[0]) => {
    outbox.current.set(payload.clientId, payload)
    send.mutate(payload)
    // Sending from deep in the history jumps back to the newest.
    listRef.current?.scrollToOffset({ offset: 0, animated: true })
  }

  const sendText = () => {
    const text = body.trim()
    if (!text) return
    haptics.press()
    typing.stop()
    dispatch({ clientId: newClientId(), out: { type: 'text', body: text, replyTo } })
    setBody('')
    setReplyTo(null)
  }

  const attach = async () => {
    setUploadError(null)
    const picked: PickedMedia | null = await pickChatMedia('library')
    if (!picked) return
    setUploading(true)
    try {
      const media = await uploadImage(await prepareChatMedia(picked), 'message')
      dispatch({
        clientId: newClientId(),
        out: { type: picked.kind === 'video' ? 'video' : 'photo', mediaId: media.id, localMediaUri: picked.uri, replyTo },
      })
      setReplyTo(null)
    } catch (error) {
      setUploadError(errorMessage(error, 'file'))
    } finally {
      setUploading(false)
    }
  }

  const other = c?.members[0]

  return (
    <KeyboardAvoidingView className="bg-background flex-1" behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <View style={{ paddingTop: insets.top + 4 }} className="border-border flex-row items-center gap-2 border-b px-3 pb-2">
        <Tap accessibilityLabel="Back" hitSlop={12} onPress={() => router.back()} className="size-11 items-center justify-center">
          <CloseIcon size={24} className="text-fg" />
        </Tap>
        <Pressable
          className="flex-1 flex-row items-center gap-3"
          disabled={c?.type !== 'direct' || !other?.username}
          onPress={() => other?.username && router.push({ pathname: '/u/[username]', params: { username: other.username } })}
        >
          <Avatar url={other?.avatar_url} name={c?.title} size="sm" />
          <View className="flex-1">
            <Text className="text-fg-strong font-bold" numberOfLines={1}>
              {c?.title ?? ' '}
            </Text>
            {c?.type === 'group' ? <Text className="text-muted-foreground text-xs">{c.members_count} people</Text> : null}
          </View>
        </Pressable>
        <Tap accessibilityLabel="Chat options" hitSlop={12} onPress={() => setMenu(true)} className="size-11 items-center justify-center">
          <MoreIcon size={22} className="text-fg" />
        </Tap>
      </View>

      <View className="flex-1">
      <FlashList
        ref={listRef}
        data={list}
        inverted
        // FlashList v2 anchors visible content by default, which fights an inverted
        // list and can open the chat mid-history. Inverted already pins the newest.
        maintainVisibleContentPosition={{ disabled: true }}
        keyExtractor={(m) => m.client_id || m.id}
        onEndReached={() => messages.hasNextPage && messages.fetchNextPage()}
        contentContainerStyle={{ paddingVertical: 12 }}
        // Inverted, so the header sits under the newest message: room for the typing peek.
        ListHeaderComponent={<TypingSpacer store={typing.store} />}
        renderItem={({ item, index }) => (
          <Bubble
            message={item}
            showSender={c?.type === 'group' && list[index + 1]?.sender?.id !== item.sender?.id}
            onLongPress={() => {
              haptics.selection()
              setSelected(item)
            }}
            onOpenMedia={() => item.media && setViewing(item.media)}
            onRetry={() => {
              const payload = outbox.current.get(item.client_id)
              if (payload) send.mutate(payload)
            }}
          />
        )}
        ListEmptyComponent={
          messages.isPending ? (
            <View className="py-10">
              <Loader />
            </View>
          ) : (
            <View className="items-center gap-2 px-8 py-16">
              <Text className="text-3xl">👋</Text>
              <Text className="text-muted-foreground text-center">Say hi to {c?.title ?? 'them'}.</Text>
            </View>
          )
        }
      />
      <TypingPeek store={typing.store} members={c?.members ?? []} />
      </View>

      {isRequest ? (
        <View style={{ paddingBottom: insets.bottom + 8 }} className="border-border gap-3 border-t px-5 pt-3">
          <Text className="text-fg text-center">
            <Text className="font-semibold">{c?.title}</Text> wants to message you. Photos and videos stay hidden until you accept.
          </Text>
          <View className="flex-row gap-3">
            <Button className="flex-1" variant="outline" loading={actions.leave.isPending} onPress={() => actions.leave.mutate(undefined, { onSuccess: () => router.back() })}>
              <Text>Delete</Text>
            </Button>
            <Button className="flex-1" loading={actions.accept.isPending} onPress={() => actions.accept.mutate()}>
              <Text>Accept</Text>
            </Button>
          </View>
        </View>
      ) : (
        <View style={{ paddingBottom: insets.bottom + 8 }} className="border-border gap-2 border-t px-3 pt-2">
          {replyTo ? (
            <View className="bg-muted flex-row items-center gap-3 rounded-md px-3 py-2">
              <View className="flex-1">
                <Text className="text-fg-strong text-xs font-semibold">Replying to {replyTo.is_mine ? 'yourself' : replyTo.sender?.display_name}</Text>
                <Text className="text-muted-foreground text-xs" numberOfLines={1}>
                  {replyTo.body ?? (replyTo.type === 'video' ? '🎬 Video' : '📷 Photo')}
                </Text>
              </View>
              <Pressable hitSlop={8} onPress={() => setReplyTo(null)} accessibilityLabel="Cancel reply">
                <CloseIcon size={16} className="text-muted-foreground" />
              </Pressable>
            </View>
          ) : null}
          {voice.active ? (
            <RecordingBar
              durationMs={voice.durationMs}
              recording={voice.recording}
              sending={voice.sending}
              onCancel={() => void voice.discard()}
              onSend={() => void sendVoice()}
            />
          ) : (
          <View className="flex-row items-end gap-2">
            <Pressable
              accessibilityLabel="Send a photo or video"
              disabled={uploading}
              onPress={() => void attach()}
              className="size-12 items-center justify-center rounded-pill active:bg-accent"
            >
              {uploading ? <Loader size="sm" /> : <AttachIcon size={24} className="text-primary" />}
            </Pressable>
            <TextInput
              value={body}
              onChangeText={(next) => {
                setBody(next)
                typing.text(next)
              }}
              placeholder="Message"
              placeholderTextColorClassName="accent-fg-dimmed"
              cursorColorClassName="accent-primary"
              multiline
              maxLength={4000}
              className="bg-muted text-fg font-normal max-h-32 min-h-12 flex-1 rounded-xl px-4 py-3 text-base"
            />
            {body.trim() ? (
              <Pressable accessibilityLabel="Send" onPress={sendText} className="bg-primary size-12 items-center justify-center rounded-pill">
                <SendIcon size={20} className="text-primary-foreground" />
              </Pressable>
            ) : (
              <Pressable
                accessibilityLabel="Record a voice note"
                onPress={() => void voice.begin()}
                className={cn('bg-secondary size-12 items-center justify-center rounded-pill active:opacity-80')}
              >
                <MicIcon size={20} className="text-fg-strong" />
              </Pressable>
            )}
          </View>
          )}
          <FieldError message={voice.error ?? uploadError ?? (send.isError ? errorMessage(send.error) : null)} />
        </View>
      )}

      {selected ? (
        <MessageMenu
          message={selected}
          onClose={() => setSelected(null)}
          onReply={() => {
            setReplyTo(selected)
            setSelected(null)
          }}
          onReact={(type) => actions.react.mutate({ messageId: selected.id, type }, { onSuccess: () => setSelected(null) })}
          onDelete={() => actions.remove.mutate(selected.id, { onSuccess: () => setSelected(null) })}
        />
      ) : null}

      <Sheet open={menu} onClose={() => setMenu(false)}>
        <SheetItem label={c?.muted ? 'Unmute' : 'Mute notifications'} onPress={() => actions.mute.mutate(!c?.muted, { onSuccess: () => setMenu(false) })} />
        <SheetItem
          label={c?.type === 'group' ? 'Leave group' : 'Delete chat'}
          destructive
          onPress={() => actions.leave.mutate(undefined, { onSuccess: () => (setMenu(false), router.back()) })}
        />
        <SheetItem label="Cancel" onPress={() => setMenu(false)} />
      </Sheet>

      {viewing ? <MediaViewer media={viewing} onClose={() => setViewing(null)} /> : null}
    </KeyboardAvoidingView>
  )
}

function MessageMenu({
  message,
  onClose,
  onReply,
  onReact,
  onDelete,
}: {
  message: Message
  onClose: () => void
  onReply: () => void
  onReact: (type: Schemas['ReactionType']) => void
  onDelete: () => void
}) {
  const report = useReport()
  const [reporting, setReporting] = useState(false)
  const real = !message.pending && !message.deleted

  return (
    <Sheet open onClose={onClose} title={reporting ? 'Why are you reporting this?' : undefined}>
      {reporting ? (
        REPORT_REASONS.map((r) => (
          <SheetItem
            key={r.value}
            label={r.label}
            onPress={() => report.mutate({ subject_type: 'message', subject_id: message.id, reason: r.value }, { onSuccess: () => (haptics.success(), onClose()) })}
          />
        ))
      ) : (
        <>
          {real ? (
            <View className="flex-row justify-between px-3 pb-2">
              {REACTIONS.map((r) => (
                <Pressable key={r.type} accessibilityLabel={r.label} onPress={() => onReact(r.type)} className="size-12 items-center justify-center rounded-pill active:bg-accent">
                  <Text className="text-2xl">{r.emoji}</Text>
                </Pressable>
              ))}
            </View>
          ) : null}
          {real ? <SheetItem label="Reply" onPress={onReply} /> : null}
          {message.body ? <SheetItem label="Copy" onPress={() => void Clipboard.setStringAsync(message.body ?? '').then(onClose)} /> : null}
          {real && message.is_mine ? <SheetItem label="Delete for everyone" destructive onPress={onDelete} /> : null}
          {real && !message.is_mine ? <SheetItem label="Report" destructive onPress={() => setReporting(true)} /> : null}
          <SheetItem label="Cancel" onPress={onClose} />
        </>
      )}
    </Sheet>
  )
}
