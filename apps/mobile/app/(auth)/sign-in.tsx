import { useMutation } from '@tanstack/react-query'
import { router, useLocalSearchParams } from 'expo-router'
import { useState } from 'react'
import { View, type TextInputProps } from 'react-native'
import type { Schemas } from '@afterhours/api-client'
import { FieldError } from '@/components/FieldError'
import { Screen } from '@/components/Screen'
import { Segmented } from '@/components/Segmented'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Text } from '@/components/ui/text'
import { SocialSignIn } from '@/features/auth/SocialSignIn'
import { api, errorMessage, unwrap } from '@/lib/api'
import { rules, useField } from '@/lib/validation'

type Channel = Schemas['SignInChannel']

const CHANNELS: { value: Channel; label: string }[] = [
  { value: 'phone', label: 'Phone' },
  { value: 'email', label: 'Email' },
  { value: 'username', label: 'Username' },
]

const INPUT: Record<Channel, TextInputProps> = {
  phone: { placeholder: '024 123 4567', keyboardType: 'phone-pad', autoComplete: 'tel-national', textContentType: 'telephoneNumber' },
  email: { placeholder: 'you@example.com', keyboardType: 'email-address', autoComplete: 'email', textContentType: 'emailAddress' },
  username: { placeholder: 'your.handle', keyboardType: 'default', autoComplete: 'username', textContentType: 'username' },
}

export default function SignIn() {
  const params = useLocalSearchParams<{ mode?: Channel }>()
  const [channel, setChannel] = useState<Channel>(params.mode ?? 'phone')

  return (
    <Screen>
      <View className="gap-2">
        <Text className="text-fg-strong text-title font-extrabold tracking-tight">Let's get you in</Text>
        <Text className="text-muted-foreground text-base">No passwords. We'll send you a 6-digit code.</Text>
      </View>
      <Segmented options={CHANNELS} value={channel} onChange={setChannel} />
      <ChannelForm key={channel} channel={channel} />
    </Screen>
  )
}

function ChannelForm({ channel }: { channel: Channel }) {
  const field = useField(rules[channel])

  const requestCode = useMutation({
    mutationFn: () => unwrap(api.POST('/auth/code', { body: { channel, identifier: field.submitValue } })),
    onSuccess: ({ data }) =>
      router.push({
        pathname: '/verify',
        params: {
          channel,
          identifier: field.submitValue,
          sentTo: data.sent_to ?? field.value,
          ...(data.dev_code ? { devCode: data.dev_code } : {}),
        },
      }),
  })

  const send = () => field.valid && !requestCode.isPending && requestCode.mutate()

  return (
    <View className="flex-1 gap-6">
      <View className="gap-2">
        <View className="flex-row items-center gap-2">
          {channel === 'phone' ? (
            <View className="bg-muted h-12 items-center justify-center rounded-md px-4">
              <Text className="text-fg font-medium">🇬🇭 +233</Text>
            </View>
          ) : null}
          {channel === 'username' ? <Text className="text-fg-muted text-xl font-semibold">@</Text> : null}
          <Input
            className="flex-1"
            {...INPUT[channel]}
            {...field.inputProps}
            autoCapitalize="none"
            autoCorrect={false}
            returnKeyType="send"
            onSubmitEditing={send}
            aria-invalid={Boolean(field.error)}
            autoFocus
          />
        </View>
        <FieldError message={field.error ?? (requestCode.isError ? errorMessage(requestCode.error, 'identifier') : null)} />
      </View>

      <View className="mt-auto gap-3">
        <Button size="lg" disabled={!field.valid} loading={requestCode.isPending} onPress={send}>
          <Text>Send code</Text>
        </Button>
        <View className="flex-row items-center gap-3 py-1">
          <View className="bg-border h-px flex-1" />
          <Text className="text-fg-dimmed text-xs uppercase tracking-widest">or</Text>
          <View className="bg-border h-px flex-1" />
        </View>
        <SocialSignIn />
      </View>
    </View>
  )
}
