import { useCallback, useEffect, useRef, useState } from 'react'
import { View } from 'react-native'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { Sticker } from '@/components/Sticker'
import { LockKeyhole } from '@/components/icons'
import { Button } from '@/components/ui/button'
import { Text } from '@/components/ui/text'
import { haptics } from '@/lib/haptics'
import { useSession } from '@/lib/session'
import { authenticate, biometricCapability, type Biometric } from './biometrics'
import { PinPad, type PinPadHandle } from './PinPad'
import { checkPin, PIN_LENGTH, type AppLockSettings } from './store'

export function LockScreen({ settings, onUnlock }: { settings: AppLockSettings; onUnlock: () => void }) {
  const insets = useSafeAreaInsets()
  const { me, signOut } = useSession()
  const [pin, setPin] = useState('')
  const [left, setLeft] = useState<number | null>(null)
  const [bio, setBio] = useState<Biometric | null>(null)
  const pad = useRef<PinPadHandle>(null)

  const unlock = useCallback(() => {
    haptics.success()
    onUnlock()
  }, [onUnlock])

  const tryBiometric = useCallback(async () => {
    if (await authenticate(`Unlock ${me?.display_name ? `as ${me.display_name.split(' ')[0]}` : ''}`.trim())) unlock()
  }, [me?.display_name, unlock])

  // Prompt for Face ID or fingerprint straight away; the PIN is there if it's cancelled.
  useEffect(() => {
    biometricCapability().then((capability) => {
      setBio(capability)
      if (settings.biometrics && capability.available) void tryBiometric()
    })
  }, [settings.biometrics, tryBiometric])

  const onPin = async (value: string) => {
    setPin(value)
    if (value.length < PIN_LENGTH) return

    const remaining = await checkPin(value)
    if (remaining === null) return unlock()

    pad.current?.shake()
    setPin('')
    setLeft(remaining)
    // Too many wrong PINs: sign out completely. Getting back in needs a sign-in code.
    if (remaining === 0) void signOut()
  }

  const first = me?.display_name?.split(' ')[0]

  return (
    <View style={{ paddingTop: insets.top + 48, paddingBottom: insets.bottom + 16 }} className="bg-background flex-1 items-center justify-between px-6">
      <View className="items-center gap-3">
        <Sticker icon={LockKeyhole} size="lg" />
        <Text className="text-fg-strong mt-3 text-3xl font-extrabold tracking-tight">{first ? `Welcome back, ${first}` : 'Welcome back'}</Text>
        <Text className={left !== null ? 'text-destructive' : 'text-muted-foreground'}>
          {left === null ? 'Enter your PIN to get back in.' : left > 0 ? `Wrong PIN. ${left} ${left === 1 ? 'try' : 'tries'} left.` : 'Signing you out…'}
        </Text>
      </View>

      <PinPad ref={pad} value={pin} onChange={onPin} onBiometric={settings.biometrics && bio?.available ? tryBiometric : undefined} />

      <Button variant="ghost" onPress={() => void signOut()}>
        <Text>Forgot PIN? Sign out</Text>
      </Button>
    </View>
  )
}
