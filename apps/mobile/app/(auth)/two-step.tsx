import { useMutation } from '@tanstack/react-query'
import { useLocalSearchParams } from 'expo-router'
import { useEffect, useState } from 'react'
import { View } from 'react-native'
import { CodeField } from '@/components/CodeField'
import { FieldError } from '@/components/FieldError'
import { Fingerprint, KeyRound } from '@/components/icons'
import { Loader } from '@/components/Loader'
import { Sticker } from '@/components/Sticker'
import { Screen } from '@/components/Screen'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Switch } from '@/components/ui/switch'
import { Text } from '@/components/ui/text'
import { useCompleteSignIn } from '@/features/auth/useCompleteSignIn'
import { useDevCodeAutofill } from '@/features/auth/useDevCodeAutofill'
import { api, errorMessage, unwrap } from '@/lib/api'
import { haptics } from '@/lib/haptics'

const RESEND_AFTER = 60

export default function TwoStep() {
  const params = useLocalSearchParams<{ challenge: string; sentTo: string; devCode?: string }>()
  const complete = useCompleteSignIn()
  const [code, setCode] = useState('')
  const [backup, setBackup] = useState('')
  const [useBackup, setUseBackup] = useState(false)
  const [remember, setRemember] = useState(true)
  const [sentTo, setSentTo] = useState(params.sentTo)
  const [devCode, setDevCode] = useState(params.devCode)
  const [wait, setWait] = useState(RESEND_AFTER)

  useEffect(() => {
    if (wait <= 0) return
    const id = setTimeout(() => setWait((s) => s - 1), 1000)
    return () => clearTimeout(id)
  }, [wait])

  const verify = useMutation({
    mutationFn: (body: { code?: string; backup_code?: string }) =>
      unwrap(api.POST('/auth/two-step', { body: { challenge: params.challenge, remember_device: remember, ...body } })),
    onSuccess: ({ data }) => complete(data),
    onError: () => {
      haptics.warning()
      setCode('')
    },
  })

  const resend = useMutation({
    mutationFn: () => unwrap(api.POST('/auth/two-step/resend', { body: { challenge: params.challenge } })),
    onSuccess: ({ data }) => {
      setWait(RESEND_AFTER)
      setSentTo(data.sent_to)
      setDevCode(data.dev_code ?? undefined)
    },
  })

  const onCode = (value: string) => {
    setCode(value)
    if (value.length === 6 && !verify.isPending) verify.mutate({ code: value })
  }
  useDevCodeAutofill(useBackup ? undefined : devCode, onCode)

  return (
    <Screen
      footer={
        <>
          {useBackup ? (
            <Button size="lg" disabled={backup.trim().length < 8} loading={verify.isPending} onPress={() => verify.mutate({ backup_code: backup.trim() })}>
              <Text>Continue</Text>
            </Button>
          ) : (
            <Button variant="ghost" disabled={wait > 0} loading={resend.isPending} onPress={() => resend.mutate()}>
              <Text>{wait > 0 ? `Resend code in ${wait}s` : 'Resend code'}</Text>
            </Button>
          )}
          <Button variant="ghost" onPress={() => setUseBackup((v) => !v)}>
            <Text>{useBackup ? 'Use a code instead' : 'Use a spare key'}</Text>
          </Button>
        </>
      }
    >
      <View className="gap-2">
        <Sticker icon={useBackup ? KeyRound : Fingerprint} />
        <Text className="text-fg-strong text-title mt-2 font-extrabold tracking-tight">Quick vibe check</Text>
        <Text className="text-muted-foreground text-base">
          {useBackup ? (
            'Drop one of your spare keys from when you turned on 2-step.'
          ) : (
            <>
              New device, who dis? We sent a code to <Text className="text-fg font-semibold">{sentTo}</Text> to make sure it's you.
            </>
          )}
        </Text>
      </View>

      {useBackup ? (
        <Input value={backup} onChangeText={setBackup} placeholder="abcd-efgh" autoCapitalize="none" autoCorrect={false} autoFocus />
      ) : (
        <CodeField value={code} onChange={onCode} />
      )}

      <View className="flex-row items-center justify-between gap-4">
        <View className="flex-1">
          <Text className="text-fg font-semibold">Remember this device</Text>
          <Text className="text-muted-foreground text-sm">Skip this step here next time.</Text>
        </View>
        <Switch checked={remember} onCheckedChange={setRemember} />
      </View>

      {verify.isPending && !useBackup ? <Loader label="Checking your code" /> : null}
      <FieldError message={verify.isError ? errorMessage(verify.error) : null} />
      <FieldError message={resend.isError ? errorMessage(resend.error) : null} />
    </Screen>
  )
}
