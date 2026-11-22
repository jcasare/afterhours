import { createApiClient } from '@afterhours/api-client'

const baseUrl = process.env.EXPO_PUBLIC_API_URL
if (!baseUrl) throw new Error('EXPO_PUBLIC_API_URL is not set')

export const api = createApiClient({ baseUrl })
