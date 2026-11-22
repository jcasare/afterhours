import { useQuery } from '@tanstack/react-query'
import { api, unwrap } from '@/lib/api'
import { useDebounced } from '@/lib/useDebounced'
import { rules } from '@/lib/validation'

/** Live availability for a handle. The user's current handle counts as available. */
export function useUsernameCheck(handle: string, current?: string | null) {
  const debounced = useDebounced(handle)
  const unchanged = Boolean(current) && handle === current
  const wellFormed = rules.username.isValid(handle)

  const availability = useQuery({
    queryKey: ['username', debounced],
    queryFn: () =>
      unwrap(api.GET('/usernames/{username}', { params: { path: { username: debounced } } })).then((r) => r.data),
    enabled: !unchanged && rules.username.isValid(debounced),
  })

  const settled = debounced === handle && availability.data?.username === handle
  const available = unchanged || (settled && availability.data?.available === true)
  const checking = !unchanged && wellFormed && !settled

  const hint = !handle
    ? null
    : handle.length >= rules.username.hintAfter && !wellFormed
      ? rules.username.message
      : settled && !available
        ? (availability.data?.reason ?? 'Taken. Try another.')
        : null

  return { available, checking, hint, unchanged }
}
