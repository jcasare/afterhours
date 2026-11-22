import { useMutation } from '@tanstack/react-query'
import { router } from 'expo-router'
import { useState } from 'react'
import { View } from 'react-native'
import { CodeField } from '@/components/CodeField'
import { useDevCodeAutofill } from '@/features/auth/useDevCodeAutofill'
import { FieldError } from '@/components/FieldError'
import { Loader } from '@/components/Loader'
import { Screen } from '@/components/Screen'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Text } from '@/components/ui/text'
import { api, errorMessage, unwrap } from '@/lib/api'
import { haptics } from '@/lib/haptics'
import { useSession, useSetMe } from '@/lib/session'
import { rules, useField } from '@/lib/validation'

export default function VerifyCampus() {
  const { me } = useSession()
  const setMe = useSetMe()
  const emailField = useField(rules.email)
  const email = emailField.submitValue
  const [code, setCode] = useState('')
  const [sent, setSent] = useState(false)
  const [devCode, setDevCode] = useState<string | null>(null)

  const request = useMutation({
    mutationFn: () => unwrap(api.POST('/me/campus/email', { body: { email } })),
    onSuccess: ({ data }) => {
      setSent(true)
      setDevCode(data.dev_code)
    },
  })

  const confirm = useMutation({
    mutationFn: (value: string) =>
      unwrap(api.POST('/me/campus/email/verify', { body: { email, code: value } })).then((r) => r.data),
    onSuccess: (next) => {
      haptics.success()
      setMe(next)
      router.back()
    },
    onError: () => {
      haptics.warning()
      setCode('')
    },
  })

  const onCode = (value: string) => {
    setCode(value)
    if (value.length === 6 && !confirm.isPending) confirm.mutate(value)
  }
  useDevCodeAutofill(devCode, onCode)

  const campus = me?.campus?.short_name ?? 'campus'

  return (
    <Screen
      footer={
        <>
          {!sent ? (
            <Button size="lg" disabled={!emailField.valid} loading={request.isPending} onPress={() => request.mutate()}>
              <Text>Send code</Text>
            </Button>
          ) : null}
          <Button variant="ghost" onPress={() => router.back()}>
            <Text>Not now</Text>
          </Button>
        </>
      }
    >
      <View className="gap-2">
        <Text className="text-fg-strong text-title font-extrabold tracking-tight">
          {sent ? 'Check your student inbox' : `Verify you're at ${campus}`}
        </Text>
        <Text className="text-muted-foreground text-base">
          {sent
            ? `Enter the code we sent to ${email}.`
            : 'Use the email your university gave you. We never show it on your profile.'}
        </Text>
      </View>

      {sent ? (
        <CodeField value={code} onChange={onCode} />
      ) : (
        <Input
          {...emailField.inputProps}
          placeholder="you@st.knust.edu.gh"
          keyboardType="email-address"
          autoCapitalize="none"
          autoCorrect={false}
          autoComplete="email"
          textContentType="emailAddress"
          returnKeyType="send"
          onSubmitEditing={() => emailField.valid && request.mutate()}
          autoFocus
        />
      )}

      <FieldError message={sent ? null : emailField.error} />
      {confirm.isPending ? <Loader label="Checking your code" /> : null}

      <FieldError message={request.isError ? errorMessage(request.error, 'email') : null} />
      <FieldError message={confirm.isError ? errorMessage(confirm.error, 'code') : null} />
    </Screen>
  )
}
