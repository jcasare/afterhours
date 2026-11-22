import type { Schemas } from '@afterhours/api-client'
import { router } from 'expo-router'
import { useState } from 'react'
import { Pressable, View } from 'react-native'
import { withUniwind } from 'uniwind'
import { Chip } from '@/components/Chip'
import { FieldError } from '@/components/FieldError'
import { X } from '@/components/icons'
import { Loader } from '@/components/Loader'
import { Screen } from '@/components/Screen'
import { Input } from '@/components/ui/input'
import { Tap } from '@/components/Tap'
import { Text } from '@/components/ui/text'
import { Button } from '@/components/ui/button'
import { INTERESTS } from '@/features/interests'
import { useUpdateMe } from '@/features/me'
import { useUsernameCheck } from '@/features/profile/useUsernameCheck'
import { errorMessage } from '@/lib/api'
import { haptics } from '@/lib/haptics'
import { useSession } from '@/lib/session'
import { cn } from '@/lib/utils'
import { rules, useField } from '@/lib/validation'

type Audience = Schemas['Audience']
type Interest = Schemas['Interest']

const CloseIcon = withUniwind(X)
const BIO_MAX = 280

const PROFILE_AUDIENCE: { value: Audience; label: string }[] = [
  { value: 'everyone', label: '🌍 Everyone' },
  { value: 'campus', label: '🏫 My campus' },
  { value: 'followers', label: '👥 Followers' },
]

// For messages, "followers" means people you follow: the ones you chose to trust.
const MESSAGE_AUDIENCE: { value: Audience; label: string }[] = [
  { value: 'everyone', label: '🌍 Everyone' },
  { value: 'campus', label: '🏫 My campus' },
  { value: 'followers', label: '👥 People I follow' },
  { value: 'nobody', label: '🔕 Requests only' },
]

export default function EditProfile() {
  const { me } = useSession()
  const update = useUpdateMe()

  const name = useField(rules.name, me?.display_name ?? '')
  const [username, setUsername] = useState(me?.username ?? '')
  const [bio, setBio] = useState(me?.profile.bio ?? '')
  const [interests, setInterests] = useState<Interest[]>(me?.profile.interests ?? [])
  const [visibility, setVisibility] = useState<Audience>(me?.profile.visibility ?? 'campus')
  const [messages, setMessages] = useState<Audience>(me?.profile.allow_messages_from ?? 'campus')
  const handle = useUsernameCheck(username, me?.username)

  if (!me) return null

  const changes: Schemas['UpdateMeRequest'] = {
    ...(name.submitValue !== me.display_name && { display_name: name.submitValue }),
    ...(username !== me.username && { username }),
    ...(bio.trim() !== (me.profile.bio ?? '') && { bio: bio.trim() || null }),
    ...(interests.join() !== me.profile.interests.join() && { interests }),
    ...(visibility !== me.profile.visibility && { visibility }),
    ...(messages !== me.profile.allow_messages_from && { allow_messages_from: messages }),
  }
  const dirty = Object.keys(changes).length > 0
  const valid = name.valid && handle.available

  const save = () =>
    update.mutate(changes, {
      onSuccess: () => {
        haptics.success()
        router.back()
      },
      onError: () => haptics.warning(),
    })

  const toggle = (value: Interest) =>
    setInterests((list) => (list.includes(value) ? list.filter((v) => v !== value) : [...list, value]))

  return (
    <Screen>
      <View className="-ml-2 flex-row items-center justify-between">
        <Tap accessibilityLabel="Close" hitSlop={12} onPress={() => router.back()} className="size-11 items-center justify-center">
          <CloseIcon size={24} className="text-fg" />
        </Tap>
        <Text className="text-fg-strong text-lg font-bold">Edit profile</Text>
        <Button size="sm" disabled={!dirty || !valid} loading={update.isPending} onPress={save}>
          <Text>Save</Text>
        </Button>
      </View>

      <Field label="Name">
        <Input {...name.inputProps} autoCapitalize="words" maxLength={60} textContentType="name" />
        <FieldError message={name.error} />
      </Field>

      <Field label="Username">
        <View className="bg-muted flex-row items-center rounded-md pl-4">
          <Text className="text-fg-muted text-lg font-semibold">@</Text>
          <Input
            value={username}
            onChangeText={(t) => setUsername(t.toLowerCase().replace(/\s/g, ''))}
            autoCapitalize="none"
            autoCorrect={false}
            maxLength={30}
            className="flex-1 border-0 bg-transparent"
          />
          <View className="pr-4">
            {handle.checking ? <Loader size="sm" /> : !handle.unchanged && handle.available ? <Text className="text-success text-sm font-semibold">Available</Text> : null}
          </View>
        </View>
        <FieldError message={handle.hint} />
        {!handle.unchanged && handle.available ? (
          <Text className="text-fg-dimmed text-xs">Your old handle stops working for sign-in once you save.</Text>
        ) : null}
      </Field>

      <Field label="Bio">
        <Input
          value={bio}
          onChangeText={setBio}
          placeholder="Level 300 CompSci · runs on jollof"
          multiline
          maxLength={BIO_MAX}
          className="h-24 py-3"
          textAlignVertical="top"
        />
        <Text className={cn('self-end font-mono text-xs', bio.length > BIO_MAX * 0.9 ? 'text-warning' : 'text-fg-dimmed')}>
          {BIO_MAX - bio.length}
        </Text>
      </Field>

      <Field label="Vibes">
        <View className="flex-row flex-wrap gap-2">
          {INTERESTS.map((i) => (
            <Chip key={i.value} label={i.label} selected={interests.includes(i.value)} onPress={() => toggle(i.value)} />
          ))}
        </View>
      </Field>

      <Field label="Who can see your profile" hint="Bio and follower lists. Your posts follow the audience you pick for each one.">
        <ChipRow options={PROFILE_AUDIENCE} value={visibility} onChange={setVisibility} />
      </Field>

      <Field label="Who can message you" hint="Everyone else lands in message requests.">
        <ChipRow options={MESSAGE_AUDIENCE} value={messages} onChange={setMessages} />
      </Field>

      <FieldError message={update.isError ? errorMessage(update.error) : null} />
    </Screen>
  )
}

function Field({ label, hint, children }: { label: string; hint?: string; children: React.ReactNode }) {
  return (
    <View className="gap-2">
      <Text className="text-muted-foreground text-sm font-semibold">{label}</Text>
      {children}
      {hint ? <Text className="text-fg-dimmed text-xs">{hint}</Text> : null}
    </View>
  )
}

function ChipRow({ options, value, onChange }: { options: { value: Audience; label: string }[]; value: Audience; onChange: (v: Audience) => void }) {
  return (
    <View className="flex-row flex-wrap gap-2">
      {options.map((o) => (
        <Chip key={o.value} label={o.label} selected={o.value === value} onPress={() => onChange(o.value)} />
      ))}
    </View>
  )
}
