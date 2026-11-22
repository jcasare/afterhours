import { useEffect, useState } from 'react'
import { ScrollView, View } from 'react-native'
import Animated, { FadeInDown } from 'react-native-reanimated'
import { useSafeAreaInsets } from 'react-native-safe-area-context'
import { Uniwind, useUniwind } from 'uniwind'
import { tokens } from '@afterhours/design-tokens'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Switch } from '@/components/ui/switch'
import { Text } from '@/components/ui/text'
import { api } from '@/lib/api'
import { haptics } from '@/lib/haptics'
import { curve } from '@/lib/motion'

const enter = (index: number) =>
  FadeInDown.duration(tokens.duration.slow)
    .delay(index * 60)
    .easing(curve('enter'))

/** Temporary screen to review the design system on device. Replaced by real navigation in Phase 1. */
export function DesignPreview() {
  const insets = useSafeAreaInsets()
  const { theme } = useUniwind()
  const [name, setName] = useState<string | null>(null)
  const [query, setQuery] = useState('')
  const [notify, setNotify] = useState(true)

  useEffect(() => {
    api.GET('/meta').then(
      ({ data }) => setName(data?.data.name ?? null),
      () => setName(null),
    )
  }, [])

  return (
    <ScrollView
      className="bg-background flex-1"
      contentContainerStyle={{ paddingTop: insets.top + 24, paddingBottom: insets.bottom + 32 }}
    >
      <View className="gap-8 px-5">
        <Animated.View entering={enter(0)} className="flex-row items-start justify-between">
          <View className="flex-1 gap-2">
            <Text className="text-muted-foreground font-mono text-xs uppercase tracking-widest">
              {name ?? 'Offline'} · design system
            </Text>
            <Text className="text-fg-strong text-4xl font-extrabold tracking-tight">After dark, by default.</Text>
          </View>
          <Button
            variant="ghost"
            size="sm"
            onPress={() => Uniwind.setTheme(theme === 'dark' ? 'light' : 'dark')}
          >
            <Text>{theme === 'dark' ? 'Light' : 'Dark'}</Text>
          </Button>
        </Animated.View>

        <Animated.View entering={enter(1)}>
          <Card className="gap-0 py-0">
            <CardContent className="gap-5 p-5">
              <Text className="text-muted-foreground text-sm font-medium">Next bus · Commercial Area stop</Text>
              <View className="flex-row items-end justify-between">
                <View className="flex-1 gap-1">
                  <Text className="text-fg-strong text-2xl font-bold tracking-tight">Unity Hall loop</Text>
                  <Text className="text-muted-foreground text-sm">Then Brunei · Pharmacy · Library</Text>
                </View>
                <Text className="text-primary font-mono-medium text-5xl">
                  4<Text className="text-muted-foreground text-base"> min</Text>
                </Text>
              </View>
              <View className="flex-row items-center gap-3">
                <Badge variant="outline" className="border-warning">
                  <Text className="text-warning">Standing</Text>
                </Badge>
                <Text className="text-fg-dimmed text-xs">Live · updated 6s ago</Text>
              </View>
            </CardContent>
          </Card>
        </Animated.View>

        <Animated.View entering={enter(2)}>
          <Card className="gap-0 py-0">
            <CardContent className="gap-5 p-5">
              <Text className="text-muted-foreground text-sm font-medium">Daily Drop · KNUST</Text>
              <Text className="text-fg-strong text-2xl font-bold leading-tight tracking-tight">
                Best late-night food spot on campus. Go.
              </Text>
              <View className="flex-row items-center justify-between">
                <Text className="text-muted-foreground text-sm">1,284 answers</Text>
                <Button onPress={haptics.success}>
                  <Text>Answer</Text>
                </Button>
              </View>
            </CardContent>
          </Card>
        </Animated.View>

        <Animated.View entering={enter(3)} className="gap-4">
          <Input value={query} onChangeText={setQuery} placeholder="Search clubs, people, events" />
          <View className="flex-row items-center justify-between">
            <Text className="text-fg">Arrival alerts</Text>
            <Switch
              checked={notify}
              onCheckedChange={(next) => {
                haptics.selection()
                setNotify(next)
              }}
            />
          </View>
          <View className="flex-row flex-wrap gap-3">
            <Button className="flex-1">
              <Text>Join club</Text>
            </Button>
            <Button variant="outline" className="flex-1">
              <Text>Interested</Text>
            </Button>
          </View>
        </Animated.View>

        <Text className="text-fg-dimmed text-xs">
          Sample content for layout only. Route and stop names are placeholders.
        </Text>
      </View>
    </ScrollView>
  )
}
