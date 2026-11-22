import { useEffect, useRef, useState } from 'react'
import { View } from 'react-native'
import { Chip } from '@/components/Chip'
import { Sheet } from '@/components/Sheet'
import { Button } from '@/components/ui/button'
import { Switch } from '@/components/ui/switch'
import { Text } from '@/components/ui/text'
import { haptics } from '@/lib/haptics'
import { useAppLock } from './AppLockProvider'
import { biometricCapability, type Biometric } from './biometrics'
import { PinPad, type PinPadHandle } from './PinPad'
import { PIN_LENGTH, setPin } from './store'

const TIMEOUTS = [
  { value: 0, label: 'Right away' },
  { value: 60_000, label: '1 min' },
  { value: 300_000, label: '5 min' },
  { value: 900_000, label: '15 min' },
]

export function AppLockSettingsSection() {
  const { settings, update } = useAppLock()
  const [bio, setBio] = useState<Biometric | null>(null)
  const [settingPin, setSettingPin] = useState(false)

  useEffect(() => {
    biometricCapability().then(setBio)
  }, [])

  return (
    <View className="gap-3">
      <Text className="text-muted-foreground text-sm font-semibold uppercase tracking-widest">App lock</Text>
      <View className="bg-card gap-4 rounded-xl p-4">
        <View className="flex-row items-center justify-between gap-4">
          <View className="flex-1 gap-0.5">
            <Text className="text-fg-strong font-semibold">Lock with {bio?.available ? `${bio.label} or PIN` : 'a PIN'}</Text>
            <Text className="text-muted-foreground text-sm">Keeps your DMs private when someone else has your phone.</Text>
          </View>
          <Switch
            checked={settings.enabled}
            onCheckedChange={(on) => (on ? setSettingPin(true) : void update({ enabled: false }))}
          />
        </View>

        {settings.enabled ? (
          <>
            {bio?.available ? (
              <View className="flex-row items-center justify-between gap-4">
                <Text className="text-fg flex-1">Use {bio.label}</Text>
                <Switch checked={settings.biometrics} onCheckedChange={(biometrics) => void update({ biometrics })} />
              </View>
            ) : null}
            <View className="gap-2">
              <Text className="text-fg">Lock after</Text>
              <View className="flex-row flex-wrap gap-2">
                {TIMEOUTS.map((t) => (
                  <Chip key={t.value} label={t.label} selected={settings.timeoutMs === t.value} onPress={() => void update({ timeoutMs: t.value })} />
                ))}
              </View>
            </View>
            <Button variant="outline" onPress={() => setSettingPin(true)}>
              <Text>Change PIN</Text>
            </Button>
          </>
        ) : null}
      </View>

      {settingPin ? (
        <SetPinSheet
          onClose={() => setSettingPin(false)}
          onSet={async (pin) => {
            await setPin(pin)
            await update({ enabled: true })
            haptics.success()
            setSettingPin(false)
          }}
        />
      ) : null}
    </View>
  )
}

function SetPinSheet({ onClose, onSet }: { onClose: () => void; onSet: (pin: string) => Promise<void> }) {
  const [first, setFirst] = useState<string | null>(null)
  const [value, setValue] = useState('')
  const pad = useRef<PinPadHandle>(null)

  const onChange = (next: string) => {
    setValue(next)
    if (next.length < PIN_LENGTH) return

    if (first === null) {
      setFirst(next)
      setValue('')
    } else if (next === first) {
      void onSet(next)
    } else {
      pad.current?.shake()
      setFirst(null)
      setValue('')
    }
  }

  return (
    <Sheet open onClose={onClose} title={first === null ? 'Pick a 4-digit PIN' : 'Type it again to confirm'}>
      <View className="items-center py-4">
        <PinPad ref={pad} value={value} onChange={onChange} />
      </View>
    </Sheet>
  )
}
