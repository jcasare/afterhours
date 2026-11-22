# Design Direction

Starting point, not final branding. The product name stays env-driven until confirmed.

Stack: DTCG tokens → Nuxt UI (web), React Native Reusables on NativeWind (mobile), Filament (admin). Rationale and MCP setup in [research/design-systems-and-transit.md](research/design-systems-and-transit.md).

## Principles

- Social and expressive, never a school portal.
- Content first: posts, posters and faces carry the colour, chrome stays quiet.
- Built for mid-range Android: dark-first surfaces (OLED-friendly), small payloads, 48dp tap targets.

## Tokens (draft)

| Token | Value | Use |
| --- | --- | --- |
| ink-950 | `#1B1026` | App background (dark) |
| plum-800 | `#3A1D52` | Raised surfaces |
| violet-500 | `#7C4DFF` | Primary actions |
| lavender-200 | `#D9CCFF` | Accents, selected states |
| sand-50 | `#F7F3EE` | Light surface |
| text-primary | `#F4EEFF` | On dark |

Typography: Plus Jakarta Sans for headlines, Inter for body. Radius scale 8 / 14 / 22. Contrast must pass WCAG AA before tokens are locked.

## Reference board

Sources from the blueprint, used for patterns only. Credit the creator on every captured screenshot and never reuse layouts or branding.

| Feature | References to study |
| --- | --- |
| Campus discovery, low-pressure joining | Coluni (Zeynep Saygısever), Unik |
| Clubs and community cards | Social Community Mobile UI (SHIMUL BILLAH), Culture & History Club App |
| Events and registration | Campus Event Finder (Arifa Parvin), Ambi, Campus Sync |
| Combined social + events + messaging | Outer, Meetclub (Zulfiyya Shikhaliyeva) |
| Shipped flows (onboarding, checkout, settings) | Mobbin |

## Next steps

1. Moodboard in Figma, 3 to 5 references per feature, creator and URL on each.
2. Design the core component set (post card, club card, event card, bottom bar, sheets) in code as shared tokens.
3. Prototype onboarding + feed and test with KNUST students on low-cost Android over mobile data.
