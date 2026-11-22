import { AsYouType, isValidPhoneNumber } from 'libphonenumber-js/min'
import { useCallback, useState } from 'react'

/** Region assumed for numbers typed without a country code. Mirrors AUTH_PHONE_REGION on the API. */
export const PHONE_REGION = 'GH'

export type Rule = {
  isValid: (value: string) => boolean
  message: string
  /** Show the hint once this many characters are typed, or on blur. */
  hintAfter: number
  format?: (value: string) => string
  normalize?: (value: string) => string
}

const USERNAME_CHARS = /^[a-z0-9._]{3,30}$/

// Client copies of the API rules. The API stays the source of truth.
export const rules = {
  phone: {
    isValid: (v) => isValidPhoneNumber(v, PHONE_REGION),
    message: 'Enter a valid Ghana number, like 024 123 4567.',
    hintAfter: 10,
    format: (v) => (v.replace(/\D/g, '').length < 4 ? v : new AsYouType(PHONE_REGION).input(v)),
  },
  email: {
    isValid: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()),
    message: 'Enter a valid email address.',
    hintAfter: 6,
    normalize: (v) => v.trim().toLowerCase(),
  },
  username: {
    isValid: (v) => USERNAME_CHARS.test(v) && !/^[._]|[._]$|[._]{2}/.test(v),
    message: '3 to 30 characters: letters, numbers, dots and underscores.',
    hintAfter: 3,
    normalize: (v) => v.trim().replace(/^@/, '').toLowerCase(),
  },
  name: {
    isValid: (v) => v.trim().length > 0 && v.trim().length <= 60,
    message: 'Add the name friends know you by.',
    hintAfter: Number.POSITIVE_INFINITY,
    normalize: (v) => v.trim(),
  },
} satisfies Record<string, Rule>

/** Controlled input state for one rule: formatted value, validity and a hint shown at the right moment. */
export function useField(rule: Rule, initial = '') {
  const [value, setRaw] = useState(initial)
  const [touched, setTouched] = useState(false)

  const setValue = useCallback((next: string) => setRaw(rule.format ? rule.format(next) : next), [rule])

  const valid = rule.isValid(value)
  const showHint = !valid && value.length > 0 && (touched || value.length >= rule.hintAfter)

  return {
    value,
    setValue,
    valid,
    error: showHint ? rule.message : null,
    /** What to send to the API. */
    submitValue: rule.normalize ? rule.normalize(value) : value,
    reset: () => {
      setRaw('')
      setTouched(false)
    },
    inputProps: { value, onChangeText: setValue, onBlur: () => setTouched(true) },
  }
}
