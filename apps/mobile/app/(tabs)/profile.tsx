import { useMutation } from '@tanstack/react-query'
import { router } from 'expo-router'
import { useState } from 'react'
import { Pressable, View } from 'react-native'
import { Uniwind, useUniwind } from 'uniwind'
import { Avatar } from '@/components/Avatar'
import { FieldError } from '@/components/FieldError'
import { Loader } from '@/components/Loader'
import { Screen } from '@/components/Screen'
import { VerifyCampusBanner } from '@/components/VerifyCampusBanner'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Switch } from '@/components/ui/switch'
import { Text } from '@/components/ui/text'
import { INTERESTS } from '@/features/interests'
import { useUpdateMe } from '@/features/me'
import { pickImages, prepareImage } from '@/features/media/prepare'
import { errorMessage, uploadImage } from '@/lib/api'
import { haptics } from '@/lib/haptics'
import { usePreferences } from '@/lib/preferences'
import { useSession } from '@/lib/session'

export default function Profile() {
  const { me, signOut } = useSession()
  const { theme } = useUniwind()
  const [preferences, setPreferences] = usePreferences()
  const [signingOut, setSigningOut] = useState(false)
  const updateMe = useUpdateMe()

  const changeAvatar = useMutation({
    mutationFn: async () => {
      const [picked] = await pickImages('library', 1, true)
      if (!picked) return null
      const media = await uploadImage(await prepareImage(picked), 'avatar')
      return updateMe.mutateAsync({ avatar_media_id: media.id })
    },
    onSuccess: (result) => result && haptics.success(),
  })

  if (!me) return null
  const vibes = INTERESTS.filter((i) => me.profile.interests.includes(i.value))

  return (
    <Screen>
      <View className="flex-row items-center gap-4">
        <Pressable accessibilityRole="button" accessibilityLabel="Change profile photo" onPress={() => changeAvatar.mutate()} disabled={changeAvatar.isPending}>
          <Avatar url={me.avatar_url} name={me.display_name} size="lg" />
          <View className="bg-primary absolute -bottom-1 -right-1 rounded-pill px-2 py-0.5">
            {changeAvatar.isPending ? (
              <Loader size="sm" dotClassName="bg-primary-foreground" label="Uploading photo" />
            ) : (
              <Text className="text-primary-foreground text-xs font-bold">Edit</Text>
            )}
          </View>
        </Pressable>
        <View className="flex-1 gap-1">
          <Text className="text-fg-strong text-2xl font-bold">{me.display_name}</Text>
          <Text className="text-muted-foreground">@{me.username}</Text>
          <View className="flex-row gap-2">
            <Badge variant="secondary">
              <Text>{me.campus?.short_name}</Text>
            </Badge>
            {me.is_campus_verified ? (
              <Badge>
                <Text>Verified student</Text>
              </Badge>
            ) : null}
          </View>
        </View>
      </View>
      <FieldError message={changeAvatar.isError ? errorMessage(changeAvatar.error) : null} />

      <View className="flex-row gap-3">
        <Button className="flex-1" onPress={() => router.push('/edit-profile')}>
          <Text>Edit profile</Text>
        </Button>
        <Button
          className="flex-1"
          variant="secondary"
          onPress={() => me.username && router.push({ pathname: '/u/[username]', params: { username: me.username } })}
        >
          <Text>View profile</Text>
        </Button>
      </View>
      {me.profile.bio ? <Text className="text-fg">{me.profile.bio}</Text> : null}

      <VerifyCampusBanner />

      {vibes.length ? (
        <View className="gap-2">
          <Text className="text-muted-foreground text-sm font-medium">Vibes</Text>
          <View className="flex-row flex-wrap gap-2">
            {vibes.map((v) => (
              <View key={v.value} className="bg-card rounded-pill px-3 py-1.5">
                <Text className="text-fg text-sm">{v.label}</Text>
              </View>
            ))}
          </View>
        </View>
      ) : null}

      <View className="bg-card gap-4 rounded-xl p-4">
        <View className="flex-row items-center justify-between gap-4">
          <View className="flex-1 gap-0.5">
            <Text className="text-fg-strong font-semibold">Low-data mode</Text>
            <Text className="text-muted-foreground text-sm">Photos load only when you tap them.</Text>
          </View>
          <Switch
            checked={preferences.lowData}
            onCheckedChange={(lowData) => {
              haptics.selection()
              setPreferences({ lowData })
            }}
          />
        </View>
        <View className="flex-row items-center justify-between gap-4">
          <View className="flex-1">
            <Text className="text-fg-strong font-semibold">Show when I'm typing</Text>
            <Text className="text-muted-foreground text-sm">Turn off and you won't see others typing either.</Text>
          </View>
          <Switch
            checked={preferences.shareTyping}
            onCheckedChange={(shareTyping) => {
              haptics.selection()
              setPreferences({ shareTyping })
            }}
          />
        </View>
        <View className="flex-row items-center justify-between gap-4">
          <Text className="text-fg-strong flex-1 font-semibold">Dark mode</Text>
          <Switch
            checked={theme === 'dark'}
            onCheckedChange={(dark) => {
              haptics.selection()
              Uniwind.setTheme(dark ? 'dark' : 'light')
            }}
          />
        </View>
      </View>

      <Button variant="secondary" onPress={() => router.push('/notification-settings')}>
        <Text>Notifications</Text>
      </Button>
      <Button variant="secondary" onPress={() => router.push('/security')}>
        <Text>{me.security.two_step_enabled ? 'Security · locked in' : 'Security · turn on 2-step'}</Text>
      </Button>

      <Button
        variant="outline"
        loading={signingOut}
        onPress={() => {
          setSigningOut(true)
          void signOut()
        }}
      >
        <Text>Sign out</Text>
      </Button>

      {__DEV__ ? (
        <Button variant="ghost" className="justify-start px-0" onPress={() => router.push('/design')}>
          <Text>Design system preview</Text>
        </Button>
      ) : null}
    </Screen>
  )
}
