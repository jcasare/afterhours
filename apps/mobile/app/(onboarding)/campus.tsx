import { useMutation, useQuery } from '@tanstack/react-query'
import { router } from 'expo-router'
import { Check } from '@/components/icons'
import { Pressable, View } from 'react-native'
import { withUniwind } from 'uniwind'
import { FieldError } from '@/components/FieldError'
import { Loader, Skeleton } from '@/components/Loader'
import { OnboardingStep } from '@/components/OnboardingStep'
import { Button } from '@/components/ui/button'
import { Text } from '@/components/ui/text'
import { api, errorMessage, unwrap } from '@/lib/api'
import { haptics } from '@/lib/haptics'
import { useSession, useSetMe } from '@/lib/session'
import { cn } from '@/lib/utils'

const CheckIcon = withUniwind(Check)

export default function CampusStep() {
  const { me } = useSession()
  const setMe = useSetMe()
  const campuses = useQuery({
    queryKey: ['campuses'],
    queryFn: () => unwrap(api.GET('/campuses')).then((r) => r.data),
  })

  const select = useMutation({
    mutationFn: (campusId: string) =>
      unwrap(api.PUT('/me/campus', { body: { campus_id: campusId } })).then((r) => r.data),
    onSuccess: (next) => {
      haptics.success()
      setMe(next)
      router.push('/name')
    },
  })

  const selected = me?.campus?.id

  return (
    <OnboardingStep
      title="Where do you study?"
      subtitle="Your campus shapes your feed, events and buses."
      footer={
        selected ? (
          <Button size="lg" onPress={() => router.push('/name')}>
            <Text>Continue</Text>
          </Button>
        ) : null
      }
    >
      <View className="gap-3">
        {campuses.data?.map((campus) => {
          const active = campus.id === selected
          const saving = select.isPending && select.variables === campus.id
          return (
            <Pressable
              key={campus.id}
              accessibilityRole="radio"
              accessibilityState={{ checked: active }}
              disabled={select.isPending}
              onPress={() => (active ? router.push('/name') : select.mutate(campus.id))}
              className={cn('flex-row items-center gap-4 rounded-lg p-5', active ? 'bg-primary' : 'bg-muted active:bg-accent')}
            >
              <View className="flex-1 gap-1">
                <Text className={cn('text-xl font-bold', active ? 'text-primary-foreground' : 'text-fg-strong')}>
                  {campus.short_name}
                </Text>
                <Text className={cn('text-sm', active ? 'text-primary-foreground' : 'text-muted-foreground')}>
                  {campus.name} · {campus.city}
                </Text>
              </View>
              {saving ? <Loader size="sm" /> : active ? <CheckIcon size={22} className="text-primary-foreground" /> : null}
            </Pressable>
          )
        })}
        {campuses.isPending ? (
          <>
            <Skeleton className="h-24 rounded-lg" />
            <Skeleton className="h-24 rounded-lg" />
          </>
        ) : null}
        <Text className="text-fg-dimmed text-sm">More campuses are coming. Starting with KNUST.</Text>
        <FieldError message={campuses.isError || select.isError ? errorMessage(campuses.error ?? select.error) : null} />
      </View>
    </OnboardingStep>
  )
}
