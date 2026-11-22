// Mirrors App\Domains\Social\Support\TextEntities on the API so what you type links the same way.
// Explicit ranges instead of \p{...}: Latin, accented and extended Latin (Twi ɛ ɔ), and combining tone marks.
const WORD = 'A-Za-z0-9_\\u00C0-\\u024F\\u0250-\\u02AF\\u0300-\\u036F\\u1E00-\\u1EFF'

export const HASHTAG = new RegExp(`(^|[^${WORD}#])#([${WORD}]{2,40})`, 'g')
export const MENTION = new RegExp(`(^|[^${WORD}.@])@([a-zA-Z0-9._]{3,30})`, 'g')

// http(s) and www. links. Trailing punctuation is left out so "see knust.edu.gh." links correctly.
export const URL = /\b(?:https?:\/\/|www\.)[^\s<>"]+/gi
const TRAILING = /[)\].,!?:;'"]+$/

export type Segment =
  | { kind: 'text'; text: string }
  | { kind: 'hashtag'; text: string; tag: string }
  | { kind: 'mention'; text: string; username: string }
  | { kind: 'url'; text: string; href: string; display: string }

const MAX_LINK_DISPLAY = 32

/** "https://www.knust.edu.gh/admissions/2026/undergrad" → "knust.edu.gh/admissions/2026/under…" */
export function shortUrl(href: string): string {
  const bare = href.replace(/^https?:\/\//i, '').replace(/^www\./i, '').replace(/\/$/, '')
  return bare.length > MAX_LINK_DISPLAY ? `${bare.slice(0, MAX_LINK_DISPLAY - 1)}…` : bare
}

/** Splits text into plain runs, #tags and @mentions, in order. */
export function segments(text: string): Segment[] {
  const found: { start: number; end: number; seg: Segment }[] = []

  // Links first: a #fragment or @ inside a URL belongs to the URL.
  for (const m of text.matchAll(URL)) {
    const raw = m[0].replace(TRAILING, '')
    const start = m.index ?? 0
    const href = /^https?:\/\//i.test(raw) ? raw : `https://${raw}`
    found.push({ start, end: start + raw.length, seg: { kind: 'url', text: raw, href, display: shortUrl(href) } })
  }

  for (const m of text.matchAll(HASHTAG)) {
    const start = (m.index ?? 0) + m[1].length
    if (/^\d+$/.test(m[2])) continue
    found.push({ start, end: start + m[2].length + 1, seg: { kind: 'hashtag', text: `#${m[2]}`, tag: m[2] } })
  }
  for (const m of text.matchAll(MENTION)) {
    const start = (m.index ?? 0) + m[1].length
    const username = m[2].replace(/[._]+$/, '')
    found.push({ start, end: start + username.length + 1, seg: { kind: 'mention', text: `@${username}`, username: username.toLowerCase() } })
  }

  // Earliest wins; ties go to links, which were added first.
  found.sort((a, b) => a.start - b.start)
  const out: Segment[] = []
  let cursor = 0
  for (const f of found) {
    if (f.start < cursor) continue
    if (f.start > cursor) out.push({ kind: 'text', text: text.slice(cursor, f.start) })
    out.push(f.seg)
    cursor = f.end
  }
  if (cursor < text.length) out.push({ kind: 'text', text: text.slice(cursor) })
  return out
}

/** The #tag or @handle being typed right before the cursor, if any. */
export function activeToken(text: string, cursor: number): { trigger: '#' | '@'; query: string; start: number } | null {
  const before = text.slice(0, cursor)
  const match = new RegExp(`(^|[^${WORD}.@#])([#@])([${WORD}.]{0,40})$`).exec(before)
  if (!match) return null
  return { trigger: match[2] as '#' | '@', query: match[3], start: before.length - match[3].length - 1 }
}
