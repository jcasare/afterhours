import { createApiClient, type Schemas } from '@afterhours/api-client'
import { File } from 'expo-file-system'
import { resolveApiUrl } from './apiUrl'

const TIMEOUT_MS = 15_000

let token: string | null = null

/** Called by the session layer only. */
export function setApiToken(next: string | null) {
  token = next
}

export const getApiToken = () => token

// A request to an unreachable host can hang for over a minute without this.
function fetchWithTimeout(request: Request): Promise<Response> {
  const controller = new AbortController()
  const timer = setTimeout(() => controller.abort(), TIMEOUT_MS)
  return fetch(request, { signal: controller.signal }).finally(() => clearTimeout(timer))
}

export const api = createApiClient({ baseUrl: resolveApiUrl(), fetch: fetchWithTimeout })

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
  if (isNetworkError(error)) return "Can't reach the server. Check your connection and try again."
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

function isNetworkError(error: unknown): boolean {
  return error instanceof Error && (error.name === 'AbortError' || error.message === 'Network request failed')
}

/** For 204 endpoints: resolves on success, throws the API error otherwise. */
export async function expectOk(promise: Promise<{ error?: unknown; response: Response }>): Promise<void> {
  const { error, response } = await promise
  if (error !== undefined || !response.ok) throw error ?? new Error(`Request failed (${response.status})`)
}

export type UploadPurpose = 'post' | 'avatar' | 'message' | 'comment'

/**
 * Multipart upload to /media. Expo's fetch needs a real Blob, so the file is wrapped in
 * expo-file-system's File; React Native's old { uri, name, type } shape is rejected.
 */
export async function uploadImage(file: { uri: string; name: string }, purpose: UploadPurpose, kind?: 'audio') {
  const form = new FormData()
  form.append('purpose', purpose)
  if (kind) form.append('kind', kind)
  form.append('file', new File(file.uri), file.name)

  return unwrap(api.POST('/media', { body: { purpose, file: '' }, bodySerializer: () => form })).then((r) => r.data)
}
