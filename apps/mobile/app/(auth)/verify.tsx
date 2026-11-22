import { useMutation } from '@tanstack/react-query'
import { useLocalSearchParams } from 'expo-router'
import { useEffect, useState } from 'react'
import { View } from 'react-native'
import type { Schemas } from '@afterhours/api-client'
import { CodeField } from '@/components/CodeField'
import { useDevCodeAutofill } from '@/features/auth/useDevCodeAutofill'
import { Loader } from '@/components/Loader'
import { FieldError } from '@/components/FieldError'
import { Screen } from '@/components/Screen'
import { Button } from '@/components/ui/button'
import { Text } from '@/components/ui/text'
import { api, errorMessage, unwrap } from '@/lib/api'
import { deviceId, deviceName } from '@/lib/device'
import { haptics } from '@/lib/haptics'
import { useCompleteSignIn } from '@/features/auth/useCompleteSignIn'

const RESEND_AFTER = 60

export default function Verify() {
  const params = useLocalSearchParams<{
    channel: Schemas['SignInChannel']
    identifier: string
    sentTo: string
    devCode?: string
  }>()
  const { channel, identifier, sentTo } = params
  const [devCode, setDevCode] = useState(params.devCode)
  const complete = useCompleteSignIn()
  const [code, setCode] = useState('')
  const [wait, setWait] = useState(RESEND_AFTER)

  useEffect(() => {
    if (wait <= 0) return
    const id = setTimeout(() => setWait((s) => s - 1), 1000)
    return () => clearTimeout(id)
  }, [wait])

  const verify = useMutation({
    mutationFn: async (value: string) =>
      unwrap(
        api.POST('/auth/code/verify', {
          body: { channel, identifier, code: value, device_name: deviceName, device_id: await deviceId() },
        }),
      ),
    onSuccess: ({ data }) => complete(data),
    onError: () => {
      haptics.warning()
      setCode('')
    },
  })

  const resend = useMutation({
    mutationFn: () => unwrap(api.POST('/auth/code', { body: { channel, identifier } })),
    onSuccess: ({ data }) => {
      setWait(RESEND_AFTER)
      setDevCode(data.dev_code ?? undefined)
    },
  })

  const onChange = (value: string) => {
    setCode(value)
    if (value.length === 6 && !verify.isPending) verify.mutate(value)
  }

  useDevCodeAutofill(devCode, onChange)

  return (
    <Screen
      footer={
        <Button variant="ghost" disabled={wait > 0} loading={resend.isPending} onPress={() => resend.mutate()}>
          <Text>{wait > 0 ? `Resend code in ${wait}s` : 'Resend code'}</Text>
        </Button>
      }
    >
      <View className="gap-2">
        <Text className="text-fg-strong text-title font-extrabold tracking-tight">Check your {channel === 'email' ? 'inbox' : 'messages'}</Text>
        <Text className="text-muted-foreground text-base">
          We sent a code to <Text className="text-fg font-semibold">{sentTo}</Text>
        </Text>
      </View>

      <CodeField value={code} onChange={onChange} />

      {verify.isPending ? <Loader label="Checking your code" /> : null}
      <FieldError message={verify.isError ? errorMessage(verify.error, 'code') : null} />
      <FieldError message={resend.isError ? errorMessage(resend.error) : null} />
    </Screen>
  )
}
