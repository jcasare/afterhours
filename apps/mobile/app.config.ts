import type { ExpoConfig } from 'expo/config'

const name = process.env.APP_NAME ?? 'AFTERHOURS'
const slug = process.env.APP_SLUG ?? 'afterhours'

const config: ExpoConfig = {
  name,
  slug,
  scheme: slug,
  version: '1.0.0',
  orientation: 'portrait',
  icon: './assets/icon.png',
  userInterfaceStyle: 'automatic',
  ios: {
    supportsTablet: true,
    bundleIdentifier: process.env.IOS_BUNDLE_ID,
  },
  android: {
    package: process.env.ANDROID_PACKAGE,
    adaptiveIcon: {
      backgroundColor: '#1B1026',
      foregroundImage: './assets/android-icon-foreground.png',
      backgroundImage: './assets/android-icon-background.png',
      monochromeImage: './assets/android-icon-monochrome.png',
    },
    predictiveBackGestureEnabled: false,
  },
  web: { favicon: './assets/favicon.png' },
  plugins: ['expo-router', 'expo-secure-store'],
  experiments: { typedRoutes: true },
}

export default config
