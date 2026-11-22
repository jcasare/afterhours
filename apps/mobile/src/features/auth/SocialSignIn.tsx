import { useMutation } from '@tanstack/react-query'
import { Pressable, View } from 'react-native'
import { useUniwind } from 'uniwind'
import { AppleMark } from '@/components/brand/AppleMark'
import { GoogleMark } from '@/components/brand/GoogleMark'
import { FieldError } from '@/components/FieldError'
import { Loader } from '@/components/Loader'
import { Text } from '@/components/ui/text'
import { api, errorMessage, unwrap } from '@/lib/api'
import { deviceName } from '@/lib/device'
import { haptics } from '@/lib/haptics'
import { useSession } from '@/lib/session'
import { cn } from '@/lib/utils'
import {
  appleCredential,
  appleSignInSupported,
  googleCredential,
  providerSignInAvailable,
  type ProviderCredential,
} from './providers'

type Provider = 'apple' | 'google'

const GET_CREDENTIAL: Record<Provider, () => Promise<ProviderCredential | null>> = {
  apple: appleCredential,
  google: googleCredential,
}

export function SocialSignIn() {
  const { signIn } = useSession()
  const { theme } = useUniwind()
  const dark = theme !== 'light'

  const mutation = useMutation({
    mutationFn: async (provider: Provider) => {
      const credential = await GET_CREDENTIAL[provider]()
      if (!credential) return null

      return unwrap(
        api.POST('/auth/{provider}', {
          params: { path: { provider } },
          body: {
            id_token: credential.idToken,
            device_name: deviceName,
            nonce: credential.nonce,
            full_name: credential.fullName,
          },
        }),
      )
    },
    onSuccess: async (result) => {
      if (!result) return
      haptics.success()
      await signIn(result.data.token, result.data.user)
    },
  })

  const busy = mutation.isPending ? mutation.variables : null
  const disabled = !providerSignInAvailable || mutation.isPending

  return (
    <View className="gap-3">
      {appleSignInSupported ? (
        // Apple HIG: solid white on dark backgrounds, solid black on light, logo plus "Continue with Apple".
        <BrandButton
          label="Continue with Apple"
          disabled={disabled}
          busy={busy === 'apple'}
          className={dark ? 'bg-white' : 'bg-black'}
          textClassName={dark ? 'text-black' : 'text-white'}
          dotClassName={dark ? 'bg-black' : 'bg-white'}
          icon={<AppleMark size={18} color={dark ? '#000000' : '#FFFFFF'} />}
          onPress={() => mutation.mutate('apple')}
        />
      ) : null}
      {/* Google branding: neutral surface with the full-colour G. */}
      <BrandButton
        label="Continue with Google"
        disabled={disabled}
        busy={busy === 'google'}
        className={dark ? 'border border-[#8E918F] bg-[#131314]' : 'border border-[#747775] bg-white'}
        textClassName={dark ? 'text-[#E3E3E3]' : 'text-[#1F1F1F]'}
        dotClassName={dark ? 'bg-[#E3E3E3]' : 'bg-[#1F1F1F]'}
        icon={<GoogleMark size={18} />}
        onPress={() => mutation.mutate('google')}
      />
      {!providerSignInAvailable ? (
        <Text className="text-fg-dimmed text-center text-xs">
          Apple and Google sign-in work in the app build, not in Expo Go.
        </Text>
      ) : null}
      <FieldError message={mutation.isError ? errorMessage(mutation.error, 'id_token') : null} />
    </View>
  )
}

type BrandButtonProps = {
  label: string
  icon: React.ReactNode
  className: string
  textClassName: string
  dotClassName: string
  disabled: boolean
  busy: boolean
  onPress: () => void
}

function BrandButton({ label, icon, className, textClassName, dotClassName, disabled, busy, onPress }: BrandButtonProps) {
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={label}
      accessibilityState={{ disabled, busy }}
      disabled={disabled}
      onPressIn={() => haptics.press()}
      onPress={onPress}
      className={cn('h-14 flex-row items-center justify-center gap-3 rounded-lg active:opacity-90', className, disabled && !busy && 'opacity-50')}
    >
      {busy ? (
        <Loader size="sm" dotClassName={dotClassName} label={`Signing in with ${label.replace('Continue with ', '')}`} />
      ) : (
        <>
          {icon}
          <Text className={cn('text-base font-semibold', textClassName)}>{label}</Text>
        </>
      )}
    </Pressable>
  )
}
