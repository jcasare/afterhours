import { useQuery } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { View } from 'react-native'
import Animated, { FadeIn, FadeInUp, ZoomIn } from 'react-native-reanimated'
import { tokens } from '@afterhours/design-tokens'
import { Chip } from '@/components/Chip'
import { FieldError } from '@/components/FieldError'
import { Loader, Skeleton } from '@/components/Loader'
import { OnboardingStep } from '@/components/OnboardingStep'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Text } from '@/components/ui/text'
import { useUpdateMe } from '@/features/me'
import { api, errorMessage, unwrap } from '@/lib/api'
import { haptics } from '@/lib/haptics'
import { curve } from '@/lib/motion'
import { useSession, useSetMe } from '@/lib/session'
import { useDebounced } from '@/lib/useDebounced'
import { rules } from '@/lib/validation'
import { cn } from '@/lib/utils'

const CELEBRATION_MS = 1600

export default function HandleStep() {
  const { me } = useSession()
  const setMe = useSetMe()
  const [handle, setHandle] = useState('')
  const [claimed, setClaimed] = useState<string | null>(null)
  const update = useUpdateMe({ deferCache: true })
  const debounced = useDebounced(handle)

  const suggestions = useQuery({
    queryKey: ['username-suggestions', me?.display_name],
    queryFn: () =>
      unwrap(api.GET('/usernames/suggestions', { params: { query: { seed: me?.display_name ?? undefined } } })).then(
        (r) => r.data,
      ),
  })

  // Pre-fill with the best idea so the fastest path is a single tap.
  const firstIdea = suggestions.data?.[0]
  useEffect(() => {
    if (firstIdea) setHandle((current) => current || firstIdea)
  }, [firstIdea])

  const availability = useQuery({
    queryKey: ['username', debounced],
    queryFn: () => unwrap(api.GET('/usernames/{username}', { params: { path: { username: debounced } } })).then((r) => r.data),
    enabled: rules.username.isValid(debounced),
  })

  const settled = debounced === handle && availability.data?.username === handle
  const available = settled && availability.data?.available === true
  const checking = rules.username.isValid(handle) && !settled
  const hint = !handle
    ? null
    : handle.length >= rules.username.hintAfter && !rules.username.isValid(handle)
      ? rules.username.message
      : settled && !available
        ? (availability.data?.reason ?? 'Taken. Try another or tap an idea below.')
        : null

  const claim = () =>
    update.mutate(
      { username: handle },
      {
        onSuccess: (next) => {
          haptics.success()
          setClaimed(handle)
          // Hold the route change so the moment lands before Home appears.
          setTimeout(() => setMe(next), CELEBRATION_MS)
        },
        onError: () => haptics.warning(),
      },
    )

  if (claimed) return <Claimed handle={claimed} />

  return (
    <OnboardingStep
      title="Claim your @"
      subtitle="Your handle is how people find you. Friends can sign in with theirs too."
      footer={
        <Button size="lg" disabled={!available} loading={update.isPending} onPress={claim}>
          <Text>{available ? `Claim @${handle}` : 'Claim handle'}</Text>
        </Button>
      }
    >
      <View className="gap-2">
        <View className="bg-muted flex-row items-center rounded-md pl-4">
          <Text className="text-fg-muted text-xl font-semibold">@</Text>
          <Input
            value={handle}
            onChangeText={(text) => setHandle(text.toLowerCase().replace(/\s/g, ''))}
            autoCapitalize="none"
            autoCorrect={false}
            autoComplete="username-new"
            maxLength={30}
            className="h-14 flex-1 border-0 bg-transparent text-xl"
          />
          {checking ? (
            <View className="pr-4">
              <Loader size="sm" label="Checking availability" />
            </View>
          ) : available ? (
            <Animated.View entering={ZoomIn.duration(tokens.duration.base)} className="pr-4">
              <Text className="text-success text-sm font-semibold">Available</Text>
            </Animated.View>
          ) : null}
        </View>
        <FieldError message={hint ?? (update.isError ? errorMessage(update.error, 'username') : null)} />
      </View>

      {suggestions.isPending ? (
        <View className="flex-row flex-wrap gap-2">
          {[28, 36, 24, 32].map((w) => (
            <Skeleton key={w} className="h-11 rounded-pill" style={{ width: w * 4 }} />
          ))}
        </View>
      ) : null}

      {suggestions.data?.length ? (
        <View className="gap-3">
          <Text className="text-muted-foreground text-sm font-medium">Ideas for you</Text>
          <View className="flex-row flex-wrap gap-2">
            {suggestions.data.map((idea) => (
              <Chip key={idea} label={`@${idea}`} selected={idea === handle} onPress={() => setHandle(idea)} />
            ))}
          </View>
          <Button variant="ghost" size="sm" className="self-start" loading={suggestions.isFetching} onPress={() => suggestions.refetch()}>
            <Text>Shuffle ideas</Text>
          </Button>
        </View>
      ) : null}
    </OnboardingStep>
  )
}

function Claimed({ handle }: { handle: string }) {
  return (
    <View className="bg-background flex-1 items-center justify-center gap-3 px-6">
      <Animated.View entering={ZoomIn.springify().damping(12)}>
        <Text className={cn('text-primary text-center text-5xl font-extrabold tracking-tight')}>@{handle}</Text>
      </Animated.View>
      <Animated.View entering={FadeInUp.delay(250).duration(tokens.duration.slow).easing(curve('enter'))}>
        <Text className="text-fg-strong text-center text-2xl font-bold">is yours.</Text>
      </Animated.View>
      <Animated.View entering={FadeIn.delay(600).duration(tokens.duration.slow)}>
        <Text className="text-muted-foreground text-center">Taking you to campus…</Text>
      </Animated.View>
    </View>
  )
}
