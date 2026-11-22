import { useEffect, useRef } from 'react'

const START_MS = 900
const PER_DIGIT_MS = 80

/**
 * Development only: types a code the API returned (AUTH_EXPOSE_CODES) into the field, digit by digit,
 * so the normal auto-submit runs. Does nothing in release builds or when no code was returned.
 */
export function useDevCodeAutofill(code: string | null | undefined, type: (partial: string) => void) {
  const latestType = useRef(type)
  latestType.current = type

  useEffect(() => {
    if (!__DEV__ || !code) return

    const timers = Array.from(code, (_, i) =>
      setTimeout(() => latestType.current(code.slice(0, i + 1)), START_MS + i * PER_DIGIT_MS),
    )
    return () => timers.forEach(clearTimeout)
  }, [code])
}
