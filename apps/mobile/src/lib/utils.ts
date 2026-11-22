import { tokens } from '@afterhours/design-tokens'
import { clsx, type ClassValue } from 'clsx'
import { extendTailwindMerge } from 'tailwind-merge'

// Our type scale (text-post, text-meta, text-title...) comes from the design tokens. Without this,
// tailwind-merge reads them as colours and drops the real colour class next to them.
const twMerge = extendTailwindMerge({
  extend: { classGroups: { 'font-size': [{ text: Object.keys(tokens.text) }] } },
})

export function cn(...inputs: ClassValue[]) {
  return twMerge(clsx(inputs))
}
