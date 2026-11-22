import { Image } from 'expo-image'
import { View } from 'react-native'
import { Text } from '@/components/ui/text'
import { cn } from '@/lib/utils'

const SIZES = { sm: 32, md: 40, lg: 80 } as const

export function Avatar({ url, name, size = 'md' }: { url?: string | null; name?: string | null; size?: keyof typeof SIZES }) {
  const px = SIZES[size]
  const initial = (name ?? '?').trim().charAt(0).toUpperCase()

  return (
    <View className={cn('bg-secondary items-center justify-center overflow-hidden rounded-pill')} style={{ width: px, height: px }}>
      {url ? (
        <Image source={url} style={{ width: px, height: px }} contentFit="cover" transition={150} accessibilityIgnoresInvertColors />
      ) : (
        <Text className="text-fg-strong font-bold" style={{ fontSize: px * 0.42 }}>
          {initial}
        </Text>
      )}
    </View>
  )
}
