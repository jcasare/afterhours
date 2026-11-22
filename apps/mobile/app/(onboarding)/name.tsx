import { router } from 'expo-router'
import { useState } from 'react'
import { FieldError } from '@/components/FieldError'
import { OnboardingStep } from '@/components/OnboardingStep'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Text } from '@/components/ui/text'
import { useUpdateMe } from '@/features/me'
import { errorMessage } from '@/lib/api'
import { useSession } from '@/lib/session'

export default function NameStep() {
  const { me } = useSession()
  const [name, setName] = useState(me?.display_name ?? '')
  const update = useUpdateMe()

  const submit = () =>
    update.mutate({ display_name: name.trim() }, { onSuccess: () => router.push('/vibes') })

  return (
    <OnboardingStep
      title="What do friends call you?"
      subtitle="This is how you show up. You can change it any time."
      footer={
        <Button size="lg" disabled={!name.trim() || update.isPending} onPress={submit}>
          <Text>Continue</Text>
        </Button>
      }
    >
      <Input
        value={name}
        onChangeText={setName}
        placeholder="Kwame"
        autoCapitalize="words"
        autoComplete="name"
        maxLength={60}
        returnKeyType="next"
        onSubmitEditing={() => name.trim() && submit()}
        autoFocus
        className="h-14 text-xl"
      />
      <FieldError message={update.isError ? errorMessage(update.error, 'display_name') : null} />
    </OnboardingStep>
  )
}
