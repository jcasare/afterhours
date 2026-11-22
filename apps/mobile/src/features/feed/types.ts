import type { Schemas } from '@afterhours/api-client'

export type Post = Schemas['Post']
export type Comment = Schemas['Comment']
export type FeedTab = Schemas['FeedTab']
export type ReactionType = Schemas['ReactionType']
export type PostPage = Schemas['PostPage']

export const REACTIONS: { type: ReactionType; emoji: string; label: string }[] = [
  { type: 'fire', emoji: '🔥', label: 'Fire' },
  { type: 'heart', emoji: '❤️', label: 'Love' },
  { type: 'laugh', emoji: '😂', label: 'Haha' },
  { type: 'wow', emoji: '😮', label: 'Wow' },
  { type: 'sad', emoji: '😢', label: 'Sad' },
]

export const emojiFor = (type: ReactionType | null | undefined) => REACTIONS.find((r) => r.type === type)?.emoji

export const REPORT_REASONS: { value: Schemas['ReportReason']; label: string }[] = [
  { value: 'spam', label: 'Spam or scam' },
  { value: 'harassment', label: 'Bullying or harassment' },
  { value: 'hate', label: 'Hate speech' },
  { value: 'sexual_content', label: 'Nudity or sexual content' },
  { value: 'violence', label: 'Violence or threats' },
  { value: 'self_harm', label: 'Self-harm' },
  { value: 'impersonation', label: 'Pretending to be someone' },
  { value: 'misinformation', label: 'False information' },
  { value: 'other', label: 'Something else' },
]
