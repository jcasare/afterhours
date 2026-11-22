import { createApiClient, type Schemas } from '@afterhours/api-client'

const baseUrl = process.env.EXPO_PUBLIC_API_URL
if (!baseUrl) throw new Error('EXPO_PUBLIC_API_URL is not set')

let token: string | null = null

/** Called by the session layer only. */
export function setApiToken(next: string | null) {
  token = next
}

export const api = createApiClient({ baseUrl })

api.use({
  onRequest({ request }) {
    request.headers.set('Accept', 'application/json')
    if (token) request.headers.set('Authorization', `Bearer ${token}`)
    return request
  },
})

type ApiError = Partial<Schemas['ValidationError']> | undefined

/** First human-readable message from an API error, preferring the given field. */
export function errorMessage(error: unknown, field?: string): string {
  const e = error as ApiError
  const fieldError = field ? e?.errors?.[field]?.[0] : undefined
  const anyFieldError = e?.errors ? Object.values(e.errors)[0]?.[0] : undefined
  return fieldError ?? anyFieldError ?? e?.message ?? 'Something went wrong. Try again.'
}

/** Unwraps openapi-fetch results so React Query sees failures as errors. */
export async function unwrap<T>(promise: Promise<{ data?: T; error?: unknown }>): Promise<T> {
  const { data, error } = await promise
  if (error !== undefined || data === undefined) throw error ?? new Error('Empty response')
  return data
}
