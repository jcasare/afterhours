import type { Schemas } from '@afterhours/api-client'
import { router } from 'expo-router'
import { useState } from 'react'
import { View } from 'react-native'
import { Chip } from '@/components/Chip'
import { FieldError } from '@/components/FieldError'
import { OnboardingStep } from '@/components/OnboardingStep'
import { Button } from '@/components/ui/button'
import { Text } from '@/components/ui/text'
import { INTERESTS } from '@/features/interests'
import { useUpdateMe } from '@/features/me'
import { errorMessage } from '@/lib/api'
import { useSession } from '@/lib/session'

const MIN_PICKS = 3

export default function VibesStep() {
  const { me } = useSession()
  const [picked, setPicked] = useState<Schemas['Interest'][]>(me?.profile.interests ?? [])
  const update = useUpdateMe()

  const toggle = (value: Schemas['Interest']) =>
    setPicked((current) => (current.includes(value) ? current.filter((v) => v !== value) : [...current, value]))

  const remaining = Math.max(0, MIN_PICKS - picked.length)

  return (
    <OnboardingStep
      title="Pick your vibes"
      subtitle="We'll use these to find your clubs, events and people."
      footer={
        <>
          <Button
            size="lg"
            disabled={remaining > 0}
            loading={update.isPending}
            onPress={() => update.mutate({ interests: picked }, { onSuccess: () => router.push('/handle') })}
          >
            <Text>{remaining > 0 ? `Pick ${remaining} more` : 'Continue'}</Text>
          </Button>
          <Button variant="ghost" onPress={() => router.push('/handle')}>
            <Text>Skip for now</Text>
          </Button>
        </>
      }
    >
      <View className="flex-row flex-wrap gap-2">
        {INTERESTS.map((interest) => (
          <Chip
            key={interest.value}
            label={interest.label}
            selected={picked.includes(interest.value)}
            onPress={() => toggle(interest.value)}
          />
        ))}
      </View>
      <FieldError message={update.isError ? errorMessage(update.error) : null} />
    </OnboardingStep>
  )
}
