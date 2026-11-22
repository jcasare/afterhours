const UNITS: [limit: number, seconds: number, suffix: string][] = [
  [60, 1, 's'],
  [3600, 60, 'm'],
  [86_400, 3600, 'h'],
  [604_800, 86_400, 'd'],
]

/** Compact relative time like "now", "5m", "3h", "2d", then a short date. */
export function timeAgo(iso: string, now = Date.now()): string {
  const seconds = Math.max(0, Math.round((now - new Date(iso).getTime()) / 1000))
  if (seconds < 30) return 'now'

  for (const [limit, unit, suffix] of UNITS) {
    if (seconds < limit) return `${Math.floor(seconds / unit)}${suffix}`
  }

  return new Date(iso).toLocaleDateString(undefined, { day: 'numeric', month: 'short' })
}

export function compactCount(n: number): string {
  if (n < 1000) return String(n)
  if (n < 10_000) return `${(n / 1000).toFixed(1).replace(/\.0$/, '')}k`
  return `${Math.round(n / 1000)}k`
}
