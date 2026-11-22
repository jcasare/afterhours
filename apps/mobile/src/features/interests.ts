import type { Schemas } from '@afterhours/api-client'

type Interest = Schemas['Interest']

export const INTERESTS: { value: Interest; label: string }[] = [
  { value: 'music', label: '🎧 Music' },
  { value: 'technology', label: '💻 Tech' },
  { value: 'entrepreneurship', label: '🚀 Startups' },
  { value: 'fashion', label: '👟 Fashion' },
  { value: 'sports', label: '⚽ Sports' },
  { value: 'gaming', label: '🎮 Gaming' },
  { value: 'entertainment', label: '🎬 Entertainment' },
  { value: 'fitness', label: '💪 Fitness' },
  { value: 'photography', label: '📸 Photography' },
  { value: 'career', label: '💼 Career' },
  { value: 'volunteering', label: '🤝 Volunteering' },
  { value: 'academics', label: '📚 Academics' },
]
