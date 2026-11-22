import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { wcagContrast } from 'culori'

const { themes } = JSON.parse(readFileSync(new URL('../dist/tokens.json', import.meta.url)))

const TEXT = 4.5 // WCAG 1.4.3
const UI = 3 // WCAG 1.4.11, and dimmed text that is never the only cue

const backgrounds = ['canvas', 'surface', 'surface-raised']
const pairs = [
  ...['fg', 'fg-strong', 'fg-toned', 'fg-muted', 'success', 'warning', 'error', 'info'].flatMap((fg) =>
    backgrounds.map((bg) => [fg, bg, TEXT]),
  ),
  ['on-primary', 'primary', TEXT],
  ['on-primary', 'primary-hover', TEXT],
  ['on-highlight', 'highlight', TEXT],
  ['fg-inverted', 'surface-inverted', TEXT],
  ['fg-dimmed', 'canvas', UI],
  ['primary', 'canvas', UI],
  ['focus', 'canvas', UI],
  ['line-accented', 'canvas', 1.5],
]

for (const [mode, roles] of Object.entries(themes)) {
  for (const [fg, bg, min] of pairs) {
    test(`${mode}: ${fg} on ${bg} >= ${min}`, () => {
      const ratio = wcagContrast(roles[fg], roles[bg])
      assert.ok(ratio >= min, `${roles[fg]} on ${roles[bg]} is ${ratio.toFixed(2)}`)
    })
  }
}
