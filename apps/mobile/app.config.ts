import type { ExpoConfig } from 'expo/config'

const name = process.env.APP_NAME ?? 'AFTERHOURS'
const slug = process.env.APP_SLUG ?? 'afterhours'

const config: ExpoConfig = {
  name,
  slug,
  owner: process.env.EXPO_OWNER,
  scheme: slug,
  version: '1.0.0',
  orientation: 'portrait',
  icon: './assets/icon.png',
  userInterfaceStyle: 'automatic',
  ios: {
    supportsTablet: true,
    bundleIdentifier: process.env.IOS_BUNDLE_ID,
    usesAppleSignIn: true,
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
  // Push tokens need an EAS project id: run `eas init`, then set EAS_PROJECT_ID.
  extra: { eas: { projectId: process.env.EAS_PROJECT_ID } },
  plugins: [
    'expo-router',
    'expo-secure-store',
    'expo-apple-authentication',
    ['expo-notifications', { color: '#baee00' }],
    ['expo-audio', { microphonePermission: 'Record voice notes for comments and chats.' }],
    ['expo-local-authentication', { faceIDPermission: 'Unlock the app with Face ID.' }],
    ['expo-image-picker', { photosPermission: 'Choose photos to share on your campus feed.', cameraPermission: 'Take photos to share on your campus feed.' }],
    // The Google plugin needs the reversed iOS client ID; skip it until one is configured.
    ...(process.env.GOOGLE_IOS_URL_SCHEME
      ? [['@react-native-google-signin/google-signin', { iosUrlScheme: process.env.GOOGLE_IOS_URL_SCHEME }] as [string, object]]
      : []),
  ],
  experiments: { typedRoutes: true },
}

export default config
