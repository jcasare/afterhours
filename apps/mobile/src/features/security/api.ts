import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { api, expectOk, unwrap } from '@/lib/api'
import { useSetMe } from '@/lib/session'

export type ContactChannel = 'email' | 'phone'

export function useDevices() {
  return useQuery({ queryKey: ['devices'], queryFn: () => unwrap(api.GET('/me/devices')).then((r) => r.data) })
}

export function useSignOutDevice() {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (id: number) => expectOk(api.DELETE('/me/devices/{device}', { params: { path: { device: id } } })),
    onSuccess: () => client.invalidateQueries({ queryKey: ['devices'] }),
  })
}

export function useAddContact() {
  const setMe = useSetMe()
  const send = useMutation({
    mutationFn: (body: { channel: ContactChannel; identifier: string }) => unwrap(api.POST('/me/contacts', { body })).then((r) => r.data),
  })
  const verify = useMutation({
    mutationFn: (body: { channel: ContactChannel; identifier: string; code: string }) =>
      unwrap(api.POST('/me/contacts/verify', { body })).then((r) => r.data),
    onSuccess: setMe,
  })
  return { send, verify }
}

export function useEnableTwoStep() {
  const setMe = useSetMe()
  return useMutation({
    mutationFn: () => unwrap(api.POST('/me/two-step')).then((r) => r.data),
    onSuccess: (data) => setMe(data.user),
  })
}

export function useRegenerateCodes() {
  return useMutation({ mutationFn: () => unwrap(api.POST('/me/two-step/backup-codes')).then((r) => r.data.backup_codes) })
}

export function useDisableTwoStep() {
  const setMe = useSetMe()
  const sendCode = useMutation({ mutationFn: () => unwrap(api.POST('/me/two-step/disable-code')).then((r) => r.data) })
  const disable = useMutation({
    mutationFn: (code: string) => unwrap(api.DELETE('/me/two-step', { body: { code } })).then((r) => r.data),
    onSuccess: setMe,
  })
  return { sendCode, disable }
}

export function useDeleteAccount() {
  return useMutation({ mutationFn: (confirm: string) => expectOk(api.DELETE('/me', { body: { confirm } })) })
}
