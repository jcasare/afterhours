import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import type { TextInputSelectionChangeEvent } from 'react-native'
import { api, unwrap } from '@/lib/api'
import { useDebounced } from '@/lib/useDebounced'
import { activeToken } from './parse'

export type Suggestion =
  | { kind: 'person'; key: string; insert: string; title: string; subtitle: string; avatar: string | null }
  | { kind: 'tag'; key: string; insert: string; title: string; subtitle: string }

/** Wires a TextInput for @ and # suggestions. Spread `inputProps`, render `suggestions`, call `pick`. */
export function useAutocomplete(value: string, setValue: (next: string) => void) {
  const [cursor, setCursor] = useState(value.length)
  const [selection, setSelection] = useState<{ start: number; end: number } | undefined>()
  const token = activeToken(value, cursor)
  const query = useDebounced(token && token.query.length >= 1 ? `${token.trigger}${token.query}` : '', 200)

  const results = useQuery({
    queryKey: ['autocomplete', query],
    enabled: query.length > 1,
    staleTime: 30_000,
    queryFn: async (): Promise<Suggestion[]> => {
      const q = query.slice(1)
      if (query.startsWith('@')) {
        const { data } = await unwrap(api.GET('/people/search', { params: { query: { q } } }))
        return data
          .filter((p) => p.username)
          .map((p) => ({ kind: 'person', key: p.id, insert: `@${p.username}`, title: p.display_name ?? p.username!, subtitle: `@${p.username}`, avatar: p.avatar_url }))
      }
      const { data } = await unwrap(api.GET('/hashtags/search', { params: { query: { q } } }))
      return data.map((t) => ({ kind: 'tag', key: t.tag, insert: `#${t.tag}`, title: `#${t.tag}`, subtitle: `${t.posts_count} posts` }))
    },
  })

  const pick = (s: Suggestion) => {
    if (!token) return
    const next = `${value.slice(0, token.start)}${s.insert} ${value.slice(cursor)}`
    const at = token.start + s.insert.length + 1
    setValue(next)
    setCursor(at)
    setSelection({ start: at, end: at })
  }

  return {
    suggestions: token && query === `${token.trigger}${token.query}` ? (results.data ?? []) : [],
    loading: results.isFetching,
    pick,
    inputProps: {
      selection,
      onSelectionChange: (e: TextInputSelectionChangeEvent) => {
        setCursor(e.nativeEvent.selection.end)
        setSelection(undefined)
      },
    },
  }
}
