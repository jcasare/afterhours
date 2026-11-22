import { StatusBar } from 'expo-status-bar'
import { useEffect, useState } from 'react'
import { StyleSheet, Text, View } from 'react-native'
import { api } from './src/lib/api'

export default function App() {
  const [name, setName] = useState<string | null>(null)
  const [failed, setFailed] = useState(false)

  useEffect(() => {
    api.GET('/meta').then(({ data }) => (data ? setName(data.data.name) : setFailed(true)), () => setFailed(true))
  }, [])

  return (
    <View style={styles.container}>
      <Text style={styles.title}>{name ?? (failed ? 'API not reachable' : '')}</Text>
      <StatusBar style="light" />
    </View>
  )
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#1B1026', alignItems: 'center', justifyContent: 'center' },
  title: { color: '#F4EEFF', fontSize: 28, fontWeight: '700' },
})
