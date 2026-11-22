import createClient, { type ClientOptions } from 'openapi-fetch'
import type { components, paths } from './schema'

export type { components, paths }
export type Schemas = components['schemas']

export function createApiClient(options: ClientOptions & { baseUrl: string }) {
  return createClient<paths>(options)
}

export type ApiClient = ReturnType<typeof createApiClient>
