# Design Direction

Starting point, not final branding. The product name stays env-driven until confirmed.

Stack: DTCG tokens (`packages/design-tokens`) → Nuxt UI (web), React Native Reusables on Uniwind (mobile), Filament (admin). Rationale in [research/design-systems-and-transit.md](research/design-systems-and-transit.md). Live reference: `/design` on the web app, `DesignPreview` screen on mobile.

## Principles

- Social and expressive, never a school portal.
- Monochrome plum-ink canvas, one accent used sparingly: primary action, focus, live data. Never decoration.
- Hierarchy through type weight and size, not card chrome. No hairline borders or drop shadows on cards.
- Content first: posts, posters and faces carry the colour.
- Built for mid-range Android: dark-first (OLED-friendly), small payloads, 48dp targets, haptics on key actions, motion that honours reduced motion.

## Tokens

| Layer | What | Source |
| --- | --- | --- |
| Palette | `ink` (plum-tinted neutral), `volt` (acid-lime accent), `mint`, `amber`, `rose`, `sky` status ramps, 50 to 950, authored in OKLCH | `tokens/primitive/color.json` |
| Roles | `canvas`, `surface*`, `fg*`, `line*`, `primary`, `on-primary`, `highlight`, `focus`, status. Separate dark and light values | `tokens/semantic/*.json` |
| Type | Bricolage Grotesque (one family, weight hierarchy, optical sizing), Geist Mono for numbers and ETAs. Scale xs to 5xl | `tokens/primitive/typography.json` |
| Shape and motion | Radius 6 / 10 / 14 / 20 / 28, durations 120 / 200 / 320 ms, standard / enter / exit curves | `tokens/primitive/dimension.json`, `motion.json` |

Social text roles (tokens, so web matches mobile):

| Class | Size / line | Use |
| --- | --- | --- |
| `text-post` | 15 / 21 | Post text, names on posts |
| `text-post-lg` | 18 / 24 | Text-only posts up to 85 characters |
| `text-comment` | 14 / 20 | Comments, inbox previews, activity |
| `text-meta` | 13 / 18 | Handles, times, counts |
| `text-message` | 16 / 22 | Chat bubbles |
| `text-headline` | 24 / 30 | Home greeting, section heads |
| `text-title` | 30 / 34 | Screen titles (iOS large titles are 34pt) |
| `text-display` | 40 / 44 | Hero moments only: welcome, claimed handle |

Text follows the phone's accessibility size, capped at 1.4×.

Dark mode: volt buttons with ink text. Light mode: ink buttons with volt text, so the accent survives both themes. Every text and control pair is checked against WCAG 2.2 AA in `pnpm --filter @afterhours/design-tokens test`.

Retention-focused interaction patterns are in [research/retention-playbook.md](research/retention-playbook.md).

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
2. Build the content components (post card, club card, event card, bus ETA card, bottom bar, sheets) on both platforms from the tokens.
3. Prototype onboarding + feed and test with KNUST students on low-cost Android over mobile data.
