export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: true },
  modules: ['@nuxt/ui'],
  css: ['~/assets/css/main.css'],
  typescript: { strict: true },
  colorMode: { preference: 'system', fallback: 'dark' },
  runtimeConfig: {
    public: {
      apiBase: 'http://localhost:8000/api/v1',
    },
  },
  routeRules: {
    '/design': { headers: { 'X-Robots-Tag': 'noindex' } },
  },
})
