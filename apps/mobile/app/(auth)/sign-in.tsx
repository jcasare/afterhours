import { useMutation } from '@tanstack/react-query'
import { router, useLocalSearchParams } from 'expo-router'
import { useState } from 'react'
import { View } from 'react-native'
import type { Schemas } from '@afterhours/api-client'
import { FieldError } from '@/components/FieldError'
import { Screen } from '@/components/Screen'
import { Segmented } from '@/components/Segmented'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Text } from '@/components/ui/text'
import { api, errorMessage, unwrap } from '@/lib/api'

type Channel = Schemas['SignInChannel']

const CHANNELS: { value: Channel; label: string }[] = [
  { value: 'phone', label: 'Phone' },
  { value: 'email', label: 'Email' },
  { value: 'username', label: 'Username' },
]

const FIELD: Record<Channel, { placeholder: string; keyboard: 'phone-pad' | 'email-address' | 'default' }> = {
  phone: { placeholder: '024 123 4567', keyboard: 'phone-pad' },
  email: { placeholder: 'you@example.com', keyboard: 'email-address' },
  username: { placeholder: 'your.handle', keyboard: 'default' },
}

export default function SignIn() {
  const params = useLocalSearchParams<{ mode?: Channel }>()
  const [channel, setChannel] = useState<Channel>(params.mode ?? 'phone')
  const [identifier, setIdentifier] = useState('')

  const requestCode = useMutation({
    mutationFn: () => unwrap(api.POST('/auth/code', { body: { channel, identifier } })),
    onSuccess: ({ data }) =>
      router.push({ pathname: '/verify', params: { channel, identifier, sentTo: data.sent_to ?? identifier } }),
  })

  const field = FIELD[channel]

  return (
    <Screen
      footer={
        <>
          <Button size="lg" disabled={!identifier.trim() || requestCode.isPending} onPress={() => requestCode.mutate()}>
            <Text>{requestCode.isPending ? 'Sending code…' : 'Send code'}</Text>
          </Button>
          <Button size="lg" variant="outline" disabled>
            <Text>Continue with Google</Text>
          </Button>
          <Text className="text-fg-dimmed text-center text-xs">
            Google sign-in arrives with the full app build. It does not run in Expo Go.
          </Text>
        </>
      }
    >
      <View className="gap-2">
        <Text className="text-fg-strong text-4xl font-extrabold tracking-tight">Let's get you in</Text>
        <Text className="text-muted-foreground text-base">No passwords. We'll send you a 6-digit code.</Text>
      </View>

      <Segmented
        options={CHANNELS}
        value={channel}
        onChange={(next) => {
          setChannel(next)
          setIdentifier('')
          requestCode.reset()
        }}
      />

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
            value={identifier}
            onChangeText={setIdentifier}
            placeholder={field.placeholder}
            keyboardType={field.keyboard}
            autoCapitalize="none"
            autoCorrect={false}
            autoComplete={channel === 'phone' ? 'tel' : channel === 'email' ? 'email' : 'username'}
            returnKeyType="send"
            onSubmitEditing={() => identifier.trim() && requestCode.mutate()}
            autoFocus
          />
        </View>
        <FieldError message={requestCode.isError ? errorMessage(requestCode.error, 'identifier') : null} />
      </View>
    </Screen>
  )
}
