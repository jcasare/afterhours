import * as Clipboard from 'expo-clipboard'
import { router } from 'expo-router'
import { useState } from 'react'
import { Pressable, Share, View } from 'react-native'
import { withUniwind } from 'uniwind'
import { CodeField } from '@/components/CodeField'
import { FieldError } from '@/components/FieldError'
import { KeyRound, ShieldAlert, ShieldCheck, X } from '@/components/icons'
import { Sticker } from '@/components/Sticker'
import { Skeleton } from '@/components/Loader'
import { Screen } from '@/components/Screen'
import { Sheet } from '@/components/Sheet'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Tap } from '@/components/Tap'
import { Text } from '@/components/ui/text'
import { AppLockSettingsSection } from '@/features/applock/AppLockSettings'
import { useDevCodeAutofill } from '@/features/auth/useDevCodeAutofill'
import {
  useAddContact,
  useDeleteAccount,
  useDevices,
  useDisableTwoStep,
  useEnableTwoStep,
  useRegenerateCodes,
  useSignOutDevice,
  type ContactChannel,
} from '@/features/security/api'
import { errorMessage } from '@/lib/api'
import { haptics } from '@/lib/haptics'
import { useSession } from '@/lib/session'
import { timeAgo } from '@/lib/time'
import { cn } from '@/lib/utils'
import { rules, useField } from '@/lib/validation'

const CloseIcon = withUniwind(X)

export default function Security() {
  const { me } = useSession()
  const [codes, setCodes] = useState<string[] | null>(null)
  if (!me) return null

  if (codes) return <BackupCodes codes={codes} onDone={() => setCodes(null)} />

  return (
    <Screen>
      <View className="-ml-2 flex-row items-center gap-1">
        <Tap accessibilityLabel="Close" hitSlop={12} onPress={() => router.back()} className="size-11 items-center justify-center">
          <CloseIcon size={24} className="text-fg" />
        </Tap>
        <Text className="text-fg-strong text-lg font-bold">Security</Text>
      </View>

      <View className={cn('gap-2 rounded-xl p-5', me.security.two_step_enabled ? 'bg-card' : 'bg-highlight')}>
        <Sticker icon={me.security.two_step_enabled ? ShieldCheck : ShieldAlert} tone={me.security.two_step_enabled ? 'primary' : 'muted'} />
        <Text className={cn('mt-2 text-2xl font-extrabold tracking-tight', me.security.two_step_enabled ? 'text-fg-strong' : 'text-on-highlight')}>
          {me.security.two_step_enabled ? "You're locked in." : 'SIM swap? Not today.'}
        </Text>
        <Text className={cn('text-sm', me.security.two_step_enabled ? 'text-muted-foreground' : 'text-on-highlight')}>
          {me.security.two_step_enabled
            ? '2-step is on. New devices need a code from your other contact, or a spare key.'
            : "Turn on 2-step and even someone with your number or inbox can't get in."}
        </Text>
      </View>

      <Section title="Ways to sign in">
        <ContactRow channel="phone" value={me.phone} verified={me.security.has_phone} />
        <ContactRow channel="email" value={me.email} verified={me.security.has_email} />
      </Section>

      <TwoStepSection onCodes={setCodes} />
      <AppLockSettingsSection />
      <DevicesSection />
      <DeleteAccountSection />
    </Screen>
  )
}

function Section({ title, children }: { title: string; children: React.ReactNode }) {
  return (
    <View className="gap-3">
      <Text className="text-muted-foreground text-sm font-semibold uppercase tracking-widest">{title}</Text>
      <View className="bg-card gap-4 rounded-xl p-4">{children}</View>
    </View>
  )
}

function ContactRow({ channel, value, verified }: { channel: ContactChannel; value: string | null; verified: boolean }) {
  const [adding, setAdding] = useState(false)
  const field = useField(channel === 'phone' ? rules.phone : rules.email)
  const [code, setCode] = useState('')
  const { send, verify } = useAddContact()

  const onCode = (v: string) => {
    setCode(v)
    if (v.length === 6 && !verify.isPending) {
      verify.mutate(
        { channel, identifier: field.submitValue, code: v },
        { onSuccess: () => (haptics.success(), setAdding(false)), onError: () => (haptics.warning(), setCode('')) },
      )
    }
  }
  useDevCodeAutofill(send.data?.dev_code, onCode)

  const label = channel === 'phone' ? 'Phone' : 'Email'

  if (verified && value && !adding) {
    return (
      <View className="flex-row items-center justify-between">
        <View>
          <Text className="text-muted-foreground text-xs font-semibold">{label}</Text>
          <Text className="text-fg-strong">{value}</Text>
        </View>
        <Badge variant="secondary">
          <Text>Verified</Text>
        </Badge>
      </View>
    )
  }

  if (!adding) {
    return (
      <View className="flex-row items-center justify-between">
        <View className="flex-1 pr-3">
          <Text className="text-fg-strong font-semibold">Add a recovery {channel}</Text>
          <Text className="text-muted-foreground text-sm">Sign in or recover your account with it.</Text>
        </View>
        <Button size="sm" variant="outline" onPress={() => setAdding(true)}>
          <Text>Add</Text>
        </Button>
      </View>
    )
  }

  return (
    <View className="gap-3">
      {send.isSuccess ? (
        <>
          <Text className="text-muted-foreground text-sm">Enter the code we sent to {send.data.sent_to}.</Text>
          <CodeField value={code} onChange={onCode} />
        </>
      ) : (
        <View className="flex-row items-center gap-2">
          {channel === 'phone' ? (
            <View className="bg-muted h-12 items-center justify-center rounded-md px-3">
              <Text className="text-fg font-medium">🇬🇭 +233</Text>
            </View>
          ) : null}
          <Input
            className="flex-1"
            {...field.inputProps}
            placeholder={channel === 'phone' ? '024 123 4567' : 'you@example.com'}
            keyboardType={channel === 'phone' ? 'phone-pad' : 'email-address'}
            autoCapitalize="none"
            autoFocus
          />
          <Button size="sm" disabled={!field.valid} loading={send.isPending} onPress={() => send.mutate({ channel, identifier: field.submitValue })}>
            <Text>Send</Text>
          </Button>
        </View>
      )}
      <FieldError message={field.error ?? (send.isError ? errorMessage(send.error, 'identifier') : verify.isError ? errorMessage(verify.error, 'code') : null)} />
      <Button size="sm" variant="ghost" className="self-start" onPress={() => (setAdding(false), send.reset(), setCode(''))}>
        <Text>Cancel</Text>
      </Button>
    </View>
  )
}

function TwoStepSection({ onCodes }: { onCodes: (codes: string[]) => void }) {
  const { me } = useSession()
  const enable = useEnableTwoStep()
  const regenerate = useRegenerateCodes()
  const { sendCode, disable } = useDisableTwoStep()
  const [code, setCode] = useState('')
  if (!me) return null

  const ready = me.security.has_email && me.security.has_phone

  const onCode = (v: string) => {
    setCode(v)
    if (v.length === 6 && !disable.isPending) {
      disable.mutate(v, { onSuccess: () => (haptics.success(), sendCode.reset(), setCode('')), onError: () => (haptics.warning(), setCode('')) })
    }
  }
  useDevCodeAutofill(sendCode.data?.dev_code, onCode)

  return (
    <Section title="2-step verification">
      {me.security.two_step_enabled ? (
        <>
          <Text className="text-fg">
            {me.security.backup_codes_remaining} backup {me.security.backup_codes_remaining === 1 ? 'code' : 'codes'} left.
          </Text>
          <Button variant="outline" loading={regenerate.isPending} onPress={() => regenerate.mutate(undefined, { onSuccess: onCodes })}>
            <Text>Get new backup codes</Text>
          </Button>
          {sendCode.isSuccess ? (
            <View className="gap-2">
              <Text className="text-muted-foreground text-sm">To turn it off, enter the code we sent to {sendCode.data.sent_to}.</Text>
              <CodeField value={code} onChange={onCode} />
            </View>
          ) : (
            <Button variant="ghost" loading={sendCode.isPending} onPress={() => sendCode.mutate()}>
              <Text className="text-destructive">Turn off 2-step verification</Text>
            </Button>
          )}
          <FieldError message={disable.isError ? errorMessage(disable.error, 'code') : null} />
        </>
      ) : (
        <>
          <Text className="text-muted-foreground text-sm">
            {ready
              ? 'Signing in on a new device will also need a code from your other contact.'
              : 'Add both a phone number and an email above first, so there is always a second way in.'}
          </Text>
          <Button disabled={!ready} loading={enable.isPending} onPress={() => enable.mutate(undefined, { onSuccess: (d) => (haptics.success(), onCodes(d.backup_codes)) })}>
            <Text>Turn on 2-step verification</Text>
          </Button>
          <FieldError message={enable.isError ? errorMessage(enable.error) : null} />
        </>
      )}
    </Section>
  )
}

function BackupCodes({ codes, onDone }: { codes: string[]; onDone: () => void }) {
  const [copied, setCopied] = useState(false)
  const text = codes.join('\n')

  return (
    <Screen
      footer={
        <Button size="lg" onPress={onDone}>
          <Text>Saved them</Text>
        </Button>
      }
    >
      <View className="gap-2">
        <Sticker icon={KeyRound} size="lg" />
        <Text className="text-fg-strong mt-2 text-3xl font-extrabold tracking-tight">Your spare keys</Text>
        <Text className="text-muted-foreground">
          Lost your phone or email? Each code gets you in once. Screenshot them or stash them somewhere safe. We won't show them again.
        </Text>
      </View>
      <View className="bg-card flex-row flex-wrap gap-y-3 rounded-xl p-5">
        {codes.map((c) => (
          <Text key={c} selectable className="text-fg-strong font-mono-medium w-1/2 text-lg">
            {c}
          </Text>
        ))}
      </View>
      <View className="flex-row gap-3">
        <Button
          className="flex-1"
          variant="outline"
          onPress={async () => {
            await Clipboard.setStringAsync(text)
            haptics.success()
            setCopied(true)
          }}
        >
          <Text>{copied ? 'Copied' : 'Copy all'}</Text>
        </Button>
        <Button className="flex-1" variant="outline" onPress={() => Share.share({ message: text })}>
          <Text>Save or share</Text>
        </Button>
      </View>
    </Screen>
  )
}

function DevicesSection() {
  const devices = useDevices()
  const signOut = useSignOutDevice()

  return (
    <Section title="Where you're signed in">
      {devices.isPending ? (
        <Skeleton className="h-10 w-full" />
      ) : (
        devices.data?.map((d) => (
          <View key={d.id} className="flex-row items-center justify-between gap-3">
            <View className="flex-1">
              <Text className="text-fg-strong font-semibold">{d.name}</Text>
              <Text className="text-muted-foreground text-sm">
                {d.is_current ? 'This device' : d.last_seen_at ? `Active ${timeAgo(d.last_seen_at)}` : 'Signed in'}
                {d.trusted ? ' · trusted' : ''}
              </Text>
            </View>
            {d.is_current ? null : (
              <Button size="sm" variant="outline" loading={signOut.isPending && signOut.variables === d.id} onPress={() => signOut.mutate(d.id)}>
                <Text>Sign out</Text>
              </Button>
            )}
          </View>
        ))
      )}
    </Section>
  )
}

function DeleteAccountSection() {
  const { me, signOut } = useSession()
  const [open, setOpen] = useState(false)
  const [confirm, setConfirm] = useState('')
  const remove = useDeleteAccount()
  const handle = me?.username ?? ''
  const matches = confirm.trim().replace(/^@/, '').toLowerCase() === handle.toLowerCase()

  return (
    <>
      <Button variant="ghost" onPress={() => setOpen(true)}>
        <Text className="text-destructive">Delete my account</Text>
      </Button>
      <Sheet open={open} onClose={() => setOpen(false)} title="Delete your account?">
        <View className="gap-4 px-3 pb-2">
          <Text className="text-fg">
            This permanently deletes your profile, posts, comments, photos and follows. It cannot be undone.
          </Text>
          <Text className="text-muted-foreground text-sm">Type @{handle} to confirm.</Text>
          <Input value={confirm} onChangeText={setConfirm} placeholder={`@${handle}`} autoCapitalize="none" autoCorrect={false} />
          <Button
            variant="destructive"
            disabled={!matches}
            loading={remove.isPending}
            onPress={() => remove.mutate(handle, { onSuccess: () => void signOut() })}
          >
            <Text>Delete forever</Text>
          </Button>
          <FieldError message={remove.isError ? errorMessage(remove.error, 'confirm') : null} />
        </View>
      </Sheet>
    </>
  )
}
