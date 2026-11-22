import { Image } from 'expo-image'
import { useState } from 'react'
import { Pressable, View } from 'react-native'
import { Text } from '@/components/ui/text'
import { usePreferences } from '@/lib/preferences'
import type { Post } from './types'

const GAP = 4

/** 1 to 4 photos. In low-data mode nothing downloads until tapped. */
export function MediaGrid({ media }: { media: Post['media'] }) {
  const [{ lowData }] = usePreferences()
  const [revealed, setRevealed] = useState(false)
  if (!media.length) return null

  if (lowData && !revealed) {
    return (
      <Pressable
        accessibilityRole="button"
        onPress={() => setRevealed(true)}
        className="bg-muted h-24 items-center justify-center rounded-lg"
      >
        <Text className="text-muted-foreground text-sm font-medium">
          Tap to load {media.length === 1 ? 'photo' : `${media.length} photos`} · low-data mode
        </Text>
      </Pressable>
    )
  }

  if (media.length === 1) {
    const [only] = media
    return <Photo uri={only.url ?? only.thumb_url ?? ''} thumb={only.thumb_url ?? undefined} aspect={Math.min(Math.max(only.width / only.height, 0.75), 1.9)} />
  }

  const rows = media.length === 2 ? [media] : media.length === 3 ? [media.slice(0, 1), media.slice(1)] : [media.slice(0, 2), media.slice(2)]

  return (
    <View className="overflow-hidden rounded-lg" style={{ gap: GAP }}>
      {rows.map((row, i) => (
        <View key={i} className="flex-row" style={{ gap: GAP }}>
          {row.map((item) => (
            <View key={item.id} className="flex-1">
              <Photo uri={item.url ?? item.thumb_url ?? ''} thumb={item.thumb_url ?? undefined} aspect={rows.length === 1 ? 0.8 : row.length === 1 ? 1.8 : 1.3} rounded={false} />
            </View>
          ))}
        </View>
      ))}
    </View>
  )
}

function Photo({ uri, thumb, aspect, rounded = true }: { uri: string; thumb?: string; aspect: number; rounded?: boolean }) {
  return (
    <Image
      source={uri}
      placeholder={thumb}
      placeholderContentFit="cover"
      contentFit="cover"
      transition={200}
      recyclingKey={uri}
      style={{ width: '100%', aspectRatio: aspect, borderRadius: rounded ? 14 : 0 }}
      className="bg-muted"
      accessibilityIgnoresInvertColors
    />
  )
}
