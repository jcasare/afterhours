import { FlashList } from '@shopify/flash-list'
import { router, useLocalSearchParams } from 'expo-router'
import { useMemo, useState } from 'react'
import { KeyboardAvoidingView, Platform, Pressable, View } from 'react-native'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { withUniwind } from 'uniwind'
import { Avatar } from '@/components/Avatar'
import { FieldError } from '@/components/FieldError'
import { RichInput } from '@/features/entities/RichInput'
import { RecordingBar } from '@/features/voice/RecordingBar'
import { useSendVoice } from '@/features/voice/useSendVoice'
import { VoicePlayer } from '@/features/voice/VoicePlayer'
import { RichText } from '@/features/entities/RichText'
import { SuggestionBar } from '@/features/entities/SuggestionBar'
import { useAutocomplete } from '@/features/entities/useAutocomplete'
import { Mic, SendHorizontal, X } from '@/components/icons'
import { Loader } from '@/components/Loader'
import { Sheet, SheetItem } from '@/components/Sheet'
import { Button } from '@/components/ui/button'
import { Tap } from '@/components/Tap'
import { Text } from '@/components/ui/text'
import { AuthorAvatar, anonEmoji } from '@/features/feed/Anon'
import { usePost, useReport } from '@/features/feed/api'
import { useAddComment, useComments, useDeleteComment } from '@/features/feed/comments'
import { PostCard, PostCardSkeleton } from '@/features/feed/PostCard'
import { REPORT_REASONS, type Comment } from '@/features/feed/types'
import { errorMessage } from '@/lib/api'
import { haptics } from '@/lib/haptics'
import { useSession } from '@/lib/session'
import { timeAgo } from '@/lib/time'
import { cn } from '@/lib/utils'

const SendIcon = withUniwind(SendHorizontal)
const MicIcon = withUniwind(Mic)
const CloseIcon = withUniwind(X)

type Row = { comment: Comment; reply: boolean }

export default function PostDetail() {
  const { id } = useLocalSearchParams<{ id: string }>()
  const insets = useSafeAreaInsets()
  const { me } = useSession()
  const post = usePost(id)
  const comments = useComments(id)
  const add = useAddComment(id)
  const [body, setBody] = useState('')
  const autocomplete = useAutocomplete(body, setBody)
  const voice = useSendVoice('comment')

  const sendVoice = async () => {
    const mediaId = await voice.send()
    if (!mediaId) return
    add.mutate(
      { media_id: mediaId, parent_id: replyTo?.id ?? null, anonymous },
      {
        onSuccess: () => {
          haptics.success()
          setReplyTo(null)
        },
      },
    )
  }
  const [replyTo, setReplyTo] = useState<Comment | null>(null)
  const [menuFor, setMenuFor] = useState<Comment | null>(null)
  const identity = post.data?.viewer.comment_identity
  const [wantsAnon, setWantsAnon] = useState(false)
  // Once you've commented here (or wrote the post), how you appear is fixed.
  const anonymous = identity?.locked ? identity.anonymous : wantsAnon

  // Flatten threads: each top-level comment followed by its replies, indented.
  const rows = useMemo<Row[]>(
    () =>
      comments.data?.pages
        .flatMap((p) => p.data)
        .flatMap((c) => [{ comment: c, reply: false }, ...(c.replies ?? []).map((r) => ({ comment: r, reply: true }))]) ?? [],
    [comments.data],
  )

  const send = () => {
    const text = body.trim()
    if (!text || add.isPending) return
    add.mutate(
      { body: text, parent_id: replyTo?.id ?? null, anonymous },
      {
        onSuccess: () => {
          haptics.success()
          setBody('')
          setReplyTo(null)
        },
      },
    )
  }

  if (post.isError) {
    return (
      <View style={{ paddingTop: insets.top + 24 }} className="bg-background flex-1 items-center gap-4 px-8">
        <Text className="text-fg-strong text-xl font-bold">This post isn't available</Text>
        <Text className="text-muted-foreground text-center">It may have been deleted, or it's not visible to you.</Text>
        <Button variant="outline" onPress={() => router.back()}>
          <Text>Go back</Text>
        </Button>
      </View>
    )
  }

  return (
    <KeyboardAvoidingView className="bg-background flex-1" behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <View style={{ paddingTop: insets.top + 4 }} className="flex-row items-center px-3">
        <Tap accessibilityLabel="Back" hitSlop={12} onPress={() => router.back()} className="size-11 items-center justify-center">
          <CloseIcon size={24} className="text-fg" />
        </Tap>
        <Text className="text-fg-strong text-lg font-bold">Post</Text>
      </View>

      <FlashList
        data={rows}
        keyExtractor={(row) => row.comment.id}
        ListHeaderComponent={
          <View className="border-border border-b pb-2">
            {post.data ? <PostCard post={post.data} linkToDetail={false} /> : <PostCardSkeleton />}
          </View>
        }
        renderItem={({ item }) => (
          <CommentRow
            row={item}
            onReply={() => setReplyTo(item.reply ? rows.find((r) => r.comment.id === item.comment.parent_id)?.comment ?? item.comment : item.comment)}
            onMore={() => setMenuFor(item.comment)}
          />
        )}
        onEndReached={() => comments.hasNextPage && comments.fetchNextPage()}
        ListEmptyComponent={
          comments.isPending ? (
            <View className="py-10">
              <Loader />
            </View>
          ) : (
            <View className="items-center gap-1 py-12">
              <Text className="text-fg-strong font-semibold">No comments yet</Text>
              <Text className="text-muted-foreground text-sm">Start the conversation.</Text>
            </View>
          )
        }
        contentContainerStyle={{ paddingBottom: 24 }}
      />

      <View style={{ paddingBottom: insets.bottom + 8 }} className="border-border gap-2 border-t px-4 pt-2">
        {replyTo ? (
          <View className="flex-row items-center justify-between">
            <Text className="text-muted-foreground text-sm">
              Replying to <Text className="text-fg font-semibold">{replyTo.author.is_anonymous ? replyTo.author.display_name : `@${replyTo.author.username}`}</Text>
            </Text>
            <Pressable hitSlop={8} onPress={() => setReplyTo(null)} accessibilityLabel="Cancel reply">
              <CloseIcon size={16} className="text-muted-foreground" />
            </Pressable>
          </View>
        ) : null}
        {me?.is_campus_verified && anonymous ? (
          <Text className="text-muted-foreground text-xs">
            {identity?.locked
              ? identity.alias === 'Author'
                ? "You're the anonymous author in this thread."
                : `You're ${identity.alias} in this thread.`
              : "Commenting anonymously. You'll stay anonymous for every comment in this thread."}
          </Text>
        ) : null}
        <SuggestionBar items={autocomplete.suggestions} onPick={autocomplete.pick} />
        {me?.is_campus_verified && voice.active ? (
          <RecordingBar
            durationMs={voice.durationMs}
            recording={voice.recording}
            sending={voice.sending || add.isPending}
            onCancel={() => void voice.discard()}
            onSend={() => void sendVoice()}
          />
        ) : me?.is_campus_verified ? (
          <View className="flex-row items-end gap-2">
            {/* Hidden once your identity here is named; shown (fixed) once it's anonymous. */}
            {identity && !(identity.locked && !identity.anonymous) ? (
              <Tap
                accessibilityRole="switch"
                accessibilityState={{ checked: anonymous, disabled: identity.locked }}
                accessibilityLabel="Comment anonymously"
                disabled={identity.locked}
                onPress={() => setWantsAnon((on) => !on)}
                className={cn('size-12 items-center justify-center rounded-pill border', anonymous ? 'bg-highlight/25 border-highlight/60' : 'border-border')}
              >
                {anonymous ? <Text className="text-xl">{anonEmoji(identity.alias)}</Text> : <Avatar url={me?.avatar_url} name={me?.display_name} size="sm" />}
              </Tap>
            ) : null}
            <RichInput
              value={body}
              onChangeText={setBody}
              placeholder={replyTo ? 'Write a reply' : 'Add a comment, @ to tag'}
              {...autocomplete.inputProps}
              placeholderTextColorClassName="accent-fg-dimmed"
              cursorColorClassName="accent-primary"
              multiline
              maxLength={1000}
              className="bg-muted text-fg font-normal max-h-32 min-h-12 flex-1 rounded-lg px-4 py-3 text-base"
            />
            {body.trim() ? (
              <Button size="icon" loading={add.isPending} onPress={send} accessibilityLabel="Send">
                <SendIcon size={20} className="text-primary-foreground" />
              </Button>
            ) : (
              <Button size="icon" variant="secondary" onPress={() => void voice.begin()} accessibilityLabel="Record a voice note">
                <MicIcon size={20} className="text-fg-strong" />
              </Button>
            )}
          </View>
        ) : (
          <Button variant="secondary" onPress={() => router.push('/verify-campus')}>
            <Text>Verify your campus to comment</Text>
          </Button>
        )}
        <FieldError message={voice.error ?? (add.isError ? errorMessage(add.error, 'body') : null)} />
      </View>

      {menuFor ? <CommentMenu postId={id} comment={menuFor} onClose={() => setMenuFor(null)} /> : null}
    </KeyboardAvoidingView>
  )
}

function CommentRow({ row, onReply, onMore }: { row: Row; onReply: () => void; onMore: () => void }) {
  const { comment, reply } = row
  return (
    <Pressable onLongPress={onMore} delayLongPress={300} className={cn('flex-row gap-3 px-5 py-3', reply && 'pl-16')}>
      <AuthorAvatar author={comment.author} size="sm" />
      <View className="flex-1 gap-1">
        <View className="flex-row flex-wrap items-center gap-1.5">
          <Text className="text-fg-strong text-meta font-semibold">{comment.author.display_name}</Text>
          {comment.author.is_post_author ? (
            <View className="bg-highlight rounded-pill px-1.5">
              <Text className="text-[10px] font-bold text-black">OP</Text>
            </View>
          ) : null}
          {comment.author.is_anonymous && comment.viewer.is_author ? <Text className="text-muted-foreground text-meta">(you)</Text> : null}
          <Text className="text-muted-foreground text-meta">· {timeAgo(comment.created_at)}</Text>
        </View>
        {comment.body ? <RichText text={comment.body} mentions={comment.mentions} className="text-fg text-comment" /> : null}
        {comment.media?.kind === 'audio' ? <VoicePlayer media={comment.media} /> : null}
        <Pressable hitSlop={8} onPress={onReply} className="self-start py-1">
          <Text className="text-muted-foreground text-meta font-semibold">Reply</Text>
        </Pressable>
      </View>
    </Pressable>
  )
}

function CommentMenu({ postId, comment, onClose }: { postId: string; comment: Comment; onClose: () => void }) {
  const remove = useDeleteComment(postId)
  const report = useReport()
  const [reporting, setReporting] = useState(false)

  const reported = () => {
    haptics.success()
    onClose()
  }

  return (
    <Sheet open onClose={onClose} title={reporting ? 'Why are you reporting this?' : undefined}>
      {reporting ? (
        REPORT_REASONS.map((reason) => (
          <SheetItem
            key={reason.value}
            label={reason.label}
            onPress={() => report.mutate({ subject_type: 'comment', subject_id: comment.id, reason: reason.value }, { onSuccess: reported })}
          />
        ))
      ) : (
        <>
          {comment.viewer.can_delete ? (
            <SheetItem label="Delete comment" destructive onPress={() => remove.mutate(comment, { onSuccess: onClose })} />
          ) : (
            <SheetItem label="Report comment" destructive onPress={() => setReporting(true)} />
          )}
          <SheetItem label="Cancel" onPress={onClose} />
        </>
      )}
    </Sheet>
  )
}
