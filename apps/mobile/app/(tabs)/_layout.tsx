import { tokens } from '@afterhours/design-tokens'
import { Tabs } from 'expo-router'
import { Bus, Compass, House, User, Users } from '@/components/icons'
import type { ComponentType } from 'react'
import { useUniwind } from 'uniwind'
import { haptics } from '@/lib/haptics'

type Icon = ComponentType<{ color: string; size: number }>

const TABS: { name: string; title: string; icon: Icon }[] = [
  { name: 'index', title: 'Home', icon: House },
  { name: 'discover', title: 'Discover', icon: Compass },
  { name: 'bus', title: 'Bus', icon: Bus },
  { name: 'clubs', title: 'Clubs', icon: Users },
  { name: 'profile', title: 'You', icon: User },
]

export default function TabsLayout() {
  const { theme } = useUniwind()
  const colors = tokens.themes[theme === 'light' ? 'light' : 'dark']

  return (
    <Tabs
      screenListeners={{ tabPress: () => haptics.selection() }}
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: colors['fg-strong'],
        tabBarInactiveTintColor: colors['fg-dimmed'],
        tabBarStyle: { backgroundColor: colors.canvas, borderTopWidth: 0, height: 64 + 8, paddingTop: 8 },
        tabBarLabelStyle: { fontFamily: tokens.fonts.sans.semibold, fontSize: 11 },
      }}
    >
      {TABS.map(({ name, title, icon: TabIcon }) => (
        <Tabs.Screen
          key={name}
          name={name}
          options={{ title, tabBarIcon: ({ color, size }) => <TabIcon color={String(color)} size={size} /> }}
        />
      ))}
    </Tabs>
  )
}
