import { Image } from 'expo-image'
import { useVideoPlayer, VideoView } from 'expo-video'
import { Modal, Pressable, View } from 'react-native'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { withUniwind } from 'uniwind'
import type { Schemas } from '@afterhours/api-client'
import { X } from '@/components/icons'

const CloseIcon = withUniwind(X)

/** Full-screen photo or video. */
export function MediaViewer({ media, onClose }: { media: Schemas['Media']; onClose: () => void }) {
  const insets = useSafeAreaInsets()

  return (
    <Modal visible animationType="fade" onRequestClose={onClose} statusBarTranslucent>
      <View className="flex-1 items-center justify-center bg-black">
        {media.kind === 'video' && media.url ? (
          <Player uri={media.url} />
        ) : (
          <Image source={media.full_url ?? media.url ?? media.thumb_url} contentFit="contain" style={{ width: '100%', height: '100%' }} />
        )}
        <Pressable
          accessibilityLabel="Close"
          onPress={onClose}
          style={{ top: insets.top + 8 }}
          className="absolute right-4 size-11 items-center justify-center rounded-pill bg-black/60"
        >
          <CloseIcon size={22} className="text-white" />
        </Pressable>
      </View>
    </Modal>
  )
}

function Player({ uri }: { uri: string }) {
  const player = useVideoPlayer(uri, (p) => {
    p.loop = false
    p.play()
  })
  return <VideoView player={player} style={{ width: '100%', height: '100%' }} contentFit="contain" nativeControls />
}
