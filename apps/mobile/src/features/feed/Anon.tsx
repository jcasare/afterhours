import type { Schemas } from '@afterhours/api-client'
import { View } from 'react-native'
import { Avatar } from '@/components/Avatar'
import { Text } from '@/components/ui/text'

const SIZES = { sm: 32, md: 40, lg: 80 } as const

const EMOJI: Record<string, string> = {
  Fox: '🦊', Owl: '🦉', Panda: '🐼', Koala: '🐨', Otter: '🦦', Tiger: '🐯', Falcon: '🦅', Dolphin: '🐬', Gecko: '🦎', Lynx: '🐱',
  Raven: '🐦‍⬛', Hippo: '🦛', Zebra: '🦓', Jaguar: '🐆', Parrot: '🦜', Badger: '🦡', Heron: '🪿', Bison: '🦬', Lemur: '🐒', Mantis: '🦗',
  Turtle: '🐢', Cheetah: '🐆', Penguin: '🐧', Wolf: '🐺', Kudu: '🦌', Rhino: '🦏', Crane: '🕊️', Antelope: '🦌', Eagle: '🦅', Hedgehog: '🦔',
  Meerkat: '🐿️', Pelican: '🐦', Gorilla: '🦍', Chameleon: '🦎', Squirrel: '🐿️', Lion: '🦁', Seal: '🦭', Ibis: '🐦', Moose: '🫎', Sparrow: '🐦',
}

/** "Anonymous Fox" → 🦊; the post itself and the thread's author wear the mask. */
export function anonEmoji(name?: string | null) {
  const animal = name?.split(' ')[1]
  return (animal && EMOJI[animal]) ?? '🎭'
}

export function AnonAvatar({ name, size = 'md' }: { name?: string | null; size?: keyof typeof SIZES }) {
  const px = SIZES[size]
  return (
    <View
      accessibilityLabel="Anonymous"
      className="bg-highlight/25 border-highlight/50 items-center justify-center rounded-pill border"
      style={{ width: px, height: px }}
    >
      <Text style={{ fontSize: px * 0.5 }}>{anonEmoji(name)}</Text>
    </View>
  )
}

/** Avatar for any author, real or anonymous. */
export function AuthorAvatar({ author, size = 'md' }: { author: Schemas['Author']; size?: keyof typeof SIZES }) {
  return author.is_anonymous ? (
    <AnonAvatar name={author.display_name} size={size} />
  ) : (
    <Avatar url={author.avatar_url} name={author.display_name} size={size} />
  )
}
