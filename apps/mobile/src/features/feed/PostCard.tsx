import { router } from 'expo-router'
import { memo, useEffect, useRef, useState } from 'react'
import { Pressable, View } from 'react-native'
import Animated, { FadeIn, FadeOut, useAnimatedStyle, useReducedMotion, useSharedValue, withSpring, withTiming, ZoomIn, ZoomOut } from 'react-native-reanimated'
import { withUniwind } from 'uniwind'
import { tokens } from '@afterhours/design-tokens'
import { Skeleton } from '@/components/Loader'
import { Tap } from '@/components/Tap'
import { Ellipsis, Flame, MessageCircle } from '@/components/icons'
import { Text } from '@/components/ui/text'
import { haptics } from '@/lib/haptics'
import { compactCount, timeAgo } from '@/lib/time'
import { cn } from '@/lib/utils'
import { useReact } from './api'
import { RichText } from '@/features/entities/RichText'
import { MediaGrid } from './MediaGrid'
import { AuthorAvatar } from './Anon'
import { PostActions } from './PostActions'
import { emojiFor, REACTIONS, type Post, type ReactionType } from './types'

const DOUBLE_TAP_MS = 260
const SHORT_POST = 85
const FlameIcon = withUniwind(Flame)
const CommentIcon = withUniwind(MessageCircle)
const MoreIcon = withUniwind(Ellipsis)

type Props = { post: Post; linkToDetail?: boolean }

/** Space between cards in a feed. */
export const PostGap = () => <View className="h-3" />

const CARD = 'bg-card border-border/60 mx-3 rounded-3xl border px-4'

export const PostCard = memo(function PostCard({ post, linkToDetail = true }: Props) {
  const react = useReact()
  const [menuOpen, setMenuOpen] = useState(false)
  const [picking, setPicking] = useState(false)
  const [burst, setBurst] = useState(0)
  const lastTap = useRef(0)
  const singleTap = useRef<ReturnType<typeof setTimeout>>(undefined)
  const reduce = useReducedMotion()
  // The whole card sinks a touch while the content is held, so taps feel physical.
  const sink = useSharedValue(1)
  const sinkStyle = useAnimatedStyle(() => ({ transform: [{ scale: sink.value }] }))

  const setReaction = (type: ReactionType | null) => {
    haptics.press()
    setPicking(false)
    react.mutate({ post, type })
  }

  useEffect(() => {
    if (!burst) return
    const id = setTimeout(() => setBurst(0), 700)
    return () => clearTimeout(id)
  }, [burst])

  useEffect(() => () => clearTimeout(singleTap.current), [])

  const openDetail = () => {
    if (!linkToDetail) return
    haptics.selection()
    router.push({ pathname: '/post/[id]', params: { id: post.id } })
  }

  // Double tap anywhere on the content: 🔥 with a burst. Single tap opens the post.
  const onContentPress = () => {
    const now = Date.now()
    if (now - lastTap.current < DOUBLE_TAP_MS) {
      clearTimeout(singleTap.current)
      lastTap.current = 0
      if (!post.viewer.reaction) setReaction('fire')
      setBurst((n) => n + 1)
      return
    }
    lastTap.current = now
    singleTap.current = setTimeout(openDetail, DOUBLE_TAP_MS)
  }

  const anonymous = post.is_anonymous === true
  const openProfile = () =>
    !anonymous && post.author.username && router.push({ pathname: '/u/[username]', params: { username: post.author.username } })

  return (
    <Animated.View style={linkToDetail ? sinkStyle : undefined} className={cn('gap-3 py-4', linkToDetail ? CARD : 'px-5')}>
      <View className="flex-row items-center gap-3">
        <Pressable
          disabled={anonymous}
          onPress={openProfile}
          accessibilityRole={anonymous ? undefined : 'link'}
          accessibilityLabel={anonymous ? 'Anonymous post' : `${post.author.display_name}'s profile`}
        >
          <AuthorAvatar author={post.author} />
        </Pressable>
        <Pressable className="flex-1" disabled={anonymous} onPress={openProfile}>
          <View className="flex-row items-center gap-2">
            <Text className="text-fg-strong text-post shrink font-semibold" numberOfLines={1}>
              {post.author.display_name}
            </Text>
            {/* Only the author ever sees this. */}
            {anonymous && post.viewer.is_author ? (
              <View className="bg-highlight rounded-pill px-2 py-0.5">
                <Text className="text-[11px] font-bold text-black">You</Text>
              </View>
            ) : null}
          </View>
          <Text className="text-muted-foreground text-meta" numberOfLines={1}>
            {anonymous ? 'posted anonymously' : `@${post.author.username}`} · {timeAgo(post.created_at)}
          </Text>
        </Pressable>
        <Tap hitSlop={12} accessibilityLabel="More options" onPress={() => setMenuOpen(true)} className="size-10 items-center justify-center rounded-pill">
          <MoreIcon size={20} className="text-muted-foreground" />
        </Tap>
      </View>

      <Pressable
        onPress={onContentPress}
        onPressIn={() => {
          if (linkToDetail && !reduce) sink.value = withTiming(0.985, { duration: 100 })
        }}
        onPressOut={() => {
          sink.value = withSpring(1, { damping: 14, stiffness: 300 })
        }}
        unstable_pressDelay={40}
        accessibilityHint="Double tap to react with fire"
        className="gap-3"
      >
        {post.body ? (
          <RichText
            text={post.body}
            mentions={post.mentions}
            // Short text-only posts read bigger, the way Threads and Facebook do it.
            className={cn('text-fg', !post.media.length && (post.body?.length ?? 0) <= SHORT_POST ? 'text-post-lg' : 'text-post')}
          />
        ) : null}
        <MediaGrid media={post.media} />
        {burst > 0 ? (
          <Animated.View
            key={burst}
            pointerEvents="none"
            entering={ZoomIn.springify().damping(9)}
            exiting={ZoomOut.duration(tokens.duration.base)}
            className="absolute inset-0 items-center justify-center"
          >
            <Text style={{ fontSize: 88 }}>🔥</Text>
          </Animated.View>
        ) : null}
      </Pressable>

      <View className="flex-row items-center gap-6">
        <Tap
          feedback="none"
          scaleTo={0.88}
          accessibilityRole="button"
          accessibilityLabel={post.viewer.reaction ? 'Remove reaction' : 'React with fire'}
          accessibilityHint="Long press for more reactions"
          onPress={() => setReaction(post.viewer.reaction ? null : 'fire')}
          onLongPress={() => {
            haptics.selection()
            setPicking((v) => !v)
          }}
          className="h-10 flex-row items-center gap-2"
        >
          {post.viewer.reaction ? (
            <Text className="text-xl">{emojiFor(post.viewer.reaction)}</Text>
          ) : (
            <FlameIcon size={22} className="text-muted-foreground" />
          )}
          <Text className={cn('font-mono-medium text-meta', post.viewer.reaction ? 'text-fg-strong' : 'text-muted-foreground')}>
            {post.counts.reactions ? compactCount(post.counts.reactions) : ''}
          </Text>
        </Tap>

        <Tap feedback="none" scaleTo={0.88} accessibilityRole="button" accessibilityLabel="Comments" onPress={openDetail} className="h-10 flex-row items-center gap-2">
          <CommentIcon size={21} className="text-muted-foreground" />
          <Text className="text-muted-foreground font-mono-medium text-meta">
            {post.counts.comments ? compactCount(post.counts.comments) : ''}
          </Text>
        </Tap>
      </View>

      {picking ? (
        <Animated.View
          entering={FadeIn.duration(tokens.duration.fast)}
          exiting={FadeOut.duration(tokens.duration.fast)}
          className="bg-popover absolute bottom-16 left-4 flex-row gap-1 rounded-pill p-1.5"
        >
          {REACTIONS.map((r, i) => (
            <Animated.View key={r.type} entering={ZoomIn.delay(i * 30).springify()}>
              <Tap
                feedback="none"
                scaleTo={0.8}
                accessibilityLabel={r.label}
                onPress={() => setReaction(r.type)}
                className={cn('size-12 items-center justify-center rounded-pill', post.viewer.reaction === r.type && 'bg-accent')}
              >
                <Text className="text-2xl">{r.emoji}</Text>
              </Tap>
            </Animated.View>
          ))}
        </Animated.View>
      ) : null}

      <PostActions post={post} open={menuOpen} onClose={() => setMenuOpen(false)} />
    </Animated.View>
  )
})

export function PostCardSkeleton() {
  return (
    <View className={cn('gap-3 py-4', CARD)}>
      <View className="flex-row items-center gap-3">
        <Skeleton className="size-10 rounded-pill" />
        <View className="flex-1 gap-2">
          <Skeleton className="h-3.5 w-32" />
          <Skeleton className="h-3 w-20" />
        </View>
      </View>
      <Skeleton className="h-4 w-full" />
      <Skeleton className="h-4 w-3/4" />
      <Skeleton className="h-48 w-full rounded-lg" />
    </View>
  )
}
