import type { Schemas } from '@afterhours/api-client'
import { Image } from 'expo-image'
import { router } from 'expo-router'
import { useRef, useState } from 'react'
import { KeyboardAvoidingView, Platform, Pressable, ScrollView, View } from 'react-native'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { withUniwind } from 'uniwind'
import { Avatar } from '@/components/Avatar'
import { Chip } from '@/components/Chip'
import { FieldError } from '@/components/FieldError'
import { Camera, ImagePlus, X } from '@/components/icons'
import { Loader } from '@/components/Loader'
import { Button } from '@/components/ui/button'
import { Text } from '@/components/ui/text'
import { RichInput } from '@/features/entities/RichInput'
import { AnonAvatar } from '@/features/feed/Anon'
import { SuggestionBar } from '@/features/entities/SuggestionBar'
import { useAutocomplete } from '@/features/entities/useAutocomplete'
import { useCreatePost } from '@/features/feed/api'
import { askForPush } from '@/features/notifications/push'
import { pickImages, prepareImage, type PickedImage } from '@/features/media/prepare'
import { errorMessage, uploadImage } from '@/lib/api'
import { haptics } from '@/lib/haptics'
import { useSession } from '@/lib/session'
import { cn } from '@/lib/utils'

const MAX_PHOTOS = 4
const MAX_LENGTH = 2000
const CloseIcon = withUniwind(X)
const GalleryIcon = withUniwind(ImagePlus)
const CameraIcon = withUniwind(Camera)

type Upload = { key: string; preview: string; status: 'uploading' | 'done' | 'error'; mediaId?: string }

const AUDIENCES: { value: Schemas['PostAudience']; label: string }[] = [
  { value: 'campus', label: '🏫 Campus' },
  { value: 'public', label: '🌍 Everyone' },
  { value: 'followers', label: '👥 Followers' },
]

export default function Compose() {
  const insets = useSafeAreaInsets()
  const { me } = useSession()
  const [body, setBody] = useState('')
  const [audience, setAudience] = useState<Schemas['PostAudience']>('campus')
  const [anonymous, setAnonymous] = useState(false)
  // Followers-only would narrow an anonymous author down to people they know.
  const audiences = anonymous ? AUDIENCES.filter((a) => a.value !== 'followers') : AUDIENCES
  const [uploads, setUploads] = useState<Upload[]>([])
  // Picked originals, kept so a failed upload can be retried.
  const originals = useRef<Record<string, PickedImage>>({})
  const create = useCreatePost()
  const autocomplete = useAutocomplete(body, setBody)

  const patch = (key: string, next: Partial<Upload>) =>
    setUploads((list) => list.map((u) => (u.key === key ? { ...u, ...next } : u)))

  const upload = async (key: string, image: PickedImage) => {
    patch(key, { status: 'uploading' })
    try {
      const media = await uploadImage(await prepareImage(image), 'post')
      patch(key, { status: 'done', mediaId: media.id })
    } catch {
      patch(key, { status: 'error' })
    }
  }

  const addPhotos = async (source: 'library' | 'camera') => {
    const picked = await pickImages(source, MAX_PHOTOS - uploads.length)
    const added = picked.map((image) => ({ image, key: `${image.uri}-${Math.random()}` }))
    setUploads((list) => [...list, ...added.map(({ image, key }) => ({ key, preview: image.uri, status: 'uploading' as const }))])
    added.forEach(({ image, key }) => {
      originals.current[key] = image
      void upload(key, image)
    })
  }

  const ready = uploads.filter((u) => u.status === 'done')
  const pending = uploads.some((u) => u.status === 'uploading')
  const failed = uploads.some((u) => u.status === 'error')
  const text = body.trim()
  const canPost = (text.length > 0 || ready.length > 0) && !pending && !failed

  const submit = () =>
    create.mutate(
      {
        type: ready.length ? 'media' : 'text',
        audience,
        body: text || undefined,
        media_ids: ready.map((u) => u.mediaId as string),
        anonymous,
      },
      {
        onSuccess: () => {
          haptics.success()
          router.back()
          // The moment a push is obviously useful: right after sharing something.
          void askForPush()
        },
        onError: () => haptics.warning(),
      },
    )

  return (
    <KeyboardAvoidingView className="bg-background flex-1" behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <View style={{ paddingTop: insets.top + 8 }} className="flex-row items-center justify-between px-4 pb-2">
        <Pressable accessibilityLabel="Discard" hitSlop={12} onPress={() => router.back()} className="size-11 items-center justify-center">
          <CloseIcon size={24} className="text-fg" />
        </Pressable>
        <Button size="sm" disabled={!canPost} loading={create.isPending} onPress={submit}>
          <Text>Post</Text>
        </Button>
      </View>

      <ScrollView keyboardShouldPersistTaps="handled" contentContainerClassName="gap-4 px-5 pb-6">
        <View className="flex-row gap-3">
          {anonymous ? <AnonAvatar /> : <Avatar url={me?.avatar_url} name={me?.display_name} />}
          <RichInput
            value={body}
            onChangeText={setBody}
            placeholder="What's happening on campus? Use # and @"
            placeholderTextColorClassName="accent-fg-dimmed"
            cursorColorClassName="accent-primary"
            multiline
            autoFocus
            maxLength={MAX_LENGTH}
            {...autocomplete.inputProps}
            className="text-fg font-normal min-h-28 flex-1 pt-2 text-lg"
            textAlignVertical="top"
          />
        </View>

        {uploads.length ? (
          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerClassName="gap-2 pl-13">
            {uploads.map((u) => (
              <View key={u.key} className="size-28 overflow-hidden rounded-md">
                <Image source={u.preview} style={{ width: '100%', height: '100%' }} contentFit="cover" />
                {u.status !== 'done' ? (
                  <Pressable
                    disabled={u.status === 'uploading'}
                    onPress={() => originals.current[u.key] && void upload(u.key, originals.current[u.key])}
                    className="absolute inset-0 items-center justify-center bg-black/45"
                  >
                    {u.status === 'uploading' ? <Loader size="sm" dotClassName="bg-white" label="Uploading photo" /> : <Text className="text-sm font-semibold text-white">Retry</Text>}
                  </Pressable>
                ) : null}
                <Pressable
                  accessibilityLabel="Remove photo"
                  onPress={() => setUploads((list) => list.filter((x) => x.key !== u.key))}
                  className="absolute right-1 top-1 size-7 items-center justify-center rounded-pill bg-black/60"
                >
                  <CloseIcon size={14} className="text-white" />
                </Pressable>
              </View>
            ))}
          </ScrollView>
        ) : null}

        <FieldError message={failed ? 'A photo did not upload. Tap it to retry, or remove it.' : null} />
        <FieldError message={create.isError ? errorMessage(create.error, 'anonymous') : null} />
      </ScrollView>

      <View style={{ paddingBottom: insets.bottom + 8 }} className="border-border gap-3 border-t px-5 pt-3">
        <SuggestionBar items={autocomplete.suggestions} onPick={autocomplete.pick} />
        {anonymous ? (
          <Text className="text-muted-foreground text-xs">
            Your name and profile stay hidden, and it won't show on your profile. Staff can still see who posted if it's reported. 3 a day.
          </Text>
        ) : null}
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerClassName="gap-2">
          <Chip
            label="🎭 Anonymous"
            selected={anonymous}
            onPress={() => {
              haptics.selection()
              if (!anonymous && audience === 'followers') setAudience('campus')
              setAnonymous(!anonymous)
            }}
          />
          <View className="bg-border my-1.5 w-px" />
          {audiences.map((a) => (
            <Chip key={a.value} label={a.label} selected={a.value === audience} onPress={() => setAudience(a.value)} />
          ))}
        </ScrollView>
        <View className="flex-row items-center justify-between">
          <View className="flex-row gap-1">
            {(['library', 'camera'] as const).map((source) => {
              const Icon = source === 'library' ? GalleryIcon : CameraIcon
              const full = uploads.length >= MAX_PHOTOS
              return (
                <Pressable
                  key={source}
                  accessibilityLabel={source === 'library' ? 'Add photos' : 'Take a photo'}
                  disabled={full}
                  onPress={() => void addPhotos(source)}
                  className={cn('size-12 items-center justify-center rounded-md active:bg-accent', full && 'opacity-40')}
                >
                  <Icon size={24} className="text-primary" />
                </Pressable>
              )
            })}
          </View>
          <Text className={cn('font-mono text-xs', body.length > MAX_LENGTH * 0.9 ? 'text-warning' : 'text-fg-dimmed')}>
            {body.length > MAX_LENGTH * 0.75 ? `${MAX_LENGTH - body.length}` : ''}
          </Text>
        </View>
      </View>
    </KeyboardAvoidingView>
  )
}
