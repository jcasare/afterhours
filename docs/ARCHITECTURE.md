# Architecture

## Shape

```text
apps/api      Laravel 12 modular monolith (REST /api/v1, Filament admin at /admin)
apps/web      Nuxt 4, SSR public club/event pages; full student web after MVP
apps/mobile   Expo (React Native), primary daily-use client
apps/driver   Expo, Android-only shuttle driver app (Transit phase)
packages/design-tokens   DTCG tokens, built for web, mobile and Filament
packages/api-client   Types generated from docs/api/openapi.yaml, typed fetch client
```

One API, one database, one set of rules. Clients never decide permissions, prices or payment state.

```mermaid
flowchart LR
  M[Expo app] -->|Bearer token| API
  D[Driver app] -->|GPS batches| API
  API -->|Reverb: bus positions| M
  W[Nuxt web] -->|Sanctum SPA cookie| API
  A[Filament admin] --> API
  API[(Laravel API)] --> PG[(PostgreSQL)]
  API --> R[(Redis: cache, queues, sessions)]
  API --> S3[(Object storage + CDN)]
  API --> FCM[FCM push]
  PS[Paystack] -->|signed webhook| API
```

## Decisions

| Area | Decision | Reason |
| --- | --- | --- |
| Backend layout | Domain folders under `app/Domains/<Domain>` (Models, Actions, Policies, Http, Events). Created as each slice lands. | Clear boundaries without microservice overhead. |
| Auth | Passwordless: 6-digit codes by SMS or email, sign-in by username (code goes to the account phone or email), and Google ID tokens verified against Google JWKS. Sanctum tokens for mobile; web will use SPA cookies. Passwords exist only for staff in Filament. | Phone-first for Ghana, no password resets, Gen Z expectations. Sign in with Apple must ship before iOS review. |
| Contract | OpenAPI spec in `docs/api/openapi.yaml` is updated in the same PR as the endpoint. Clients consume generated types. | Prevents client/server drift. |
| Admin | Filament panel for staff (moderation, campuses, inventory, orders). Club and event organiser tools live in Nuxt. | Fast internal CRUD; organisers get the product's design language. |
| Campus scoping | `campus_id` on users' memberships and on all campus content. Enforced by policies and query scopes on the server. | Multi-university from day one. |
| IDs | ULIDs for public-facing records. | Non-enumerable, sortable, URL-safe. |
| Realtime | Laravel Reverb, introduced with messaging in Phase 2. Bus tracking and live updates reuse it. Clients fall back to polling. | Chat needs instant delivery; bus positions need sub-15 s. |
| Design system | DTCG tokens in `packages/design-tokens` built by Style Dictionary. Nuxt UI v4 on web, React Native Reusables on Uniwind (Tailwind v4, same token CSS as web) on mobile, Filament themed from the same tokens. | No component library spans Vue and React Native, so tokens are the shared layer. See [research](research/design-systems-and-transit.md). |
| Maps | MapLibre with OpenStreetMap tiles. | No per-load licence cost at campus scale. |
| Driver tracking | Separate Expo driver app (`apps/driver`) with background location. | Keeps background-location permission and its Play review out of the student app. |
| Payments | Paystack (MoMo + card). Server confirms via webhook and verify call; client redirects are never trusted. | Ghana coverage. Merchant checks still pending. |
| Push | FCM through a queued notification channel. | One pipeline for Android/iOS. |

## Domains

| Domain | Owns |
| --- | --- |
| Identity | users, auth tokens, profiles, privacy settings, blocks |
| Campus | campuses, email domains, campus memberships, verification |
| Social | posts, media, reactions, comments, bookmarks, follows, polls, Daily Drop |
| Clubs | clubs, roles, memberships, join requests, club posts |
| Messaging | conversations, participants, messages, reactions, message requests, voice notes. See [messaging-and-social.md](features/messaging-and-social.md) |
| Social graph | follows, follow requests, close friends, Moments, statuses, profile songs, friend sparks, contact matching |
| Events | events, ticket types, RSVPs, tickets, check-ins |
| Commerce | products, inventory, carts, orders, fulfilment |
| Payments | payment intents, provider transactions, webhooks, refunds |
| Notifications | device tokens, notification preferences, delivery |
| Moderation | reports, moderation actions, appeals, anonymous author audit |
| Academics | colleges, departments, programmes, curricula, student programmes, past papers, course tips, study groups, course resources, course reps, takedowns (see [study-hub.md](features/study-hub.md)); semesters, academic dates, venues, course catalogue, enrolments, class sessions and exceptions, exams, deadlines, timetable shares, ICS feeds. See [timetable-calendar.md](features/timetable-calendar.md) |
| Transit | routes, stops, shapes, calendars, trips, vehicles, shifts, positions, alerts, stop subscriptions, ETA |
| Ranking | interaction events, affinities, candidate generation, feed ranking, churn risk, experiments. See [recommendation-engine.md](research/recommendation-engine.md) |

Cross-domain calls go through Actions or domain events, never through another domain's tables directly.

## Privacy by design

- **Commerce isolation.** Orders reference `user_id` only. No social table joins to commerce. Recommendation code has no read access to commerce.
- **Anonymous posts.** `posts.author_id` is null for anonymous posts. The real author is stored in `anonymous_post_authors`, readable only through a gated Filament action that writes an audit log entry.
- **Notification copy.** Order notifications use neutral wording ("Your order is ready for pickup") with no product names.
- **Location.** Students are never tracked. Driver positions exist only inside a shift, are published against the vehicle (not the driver's name), and are deleted after 30 days.
- **Messages.** Encrypted in transit and at rest, not end-to-end in the MVP. Staff see message content only through reports, audit-logged. Media in message requests stays hidden until accepted.
- **Study Hub.** Programme and level are private by default. Past papers are reviewed before publishing, "leaked" reports hide them at once, and takedown requests are handled within 24 hours. Tips never name or rate lecturers.
- **No live location.** Status is free text only, and there is no friends map.
- **Timetables.** Owner-only by default. Share links copy sessions and never grant live access. "Free together" needs consent both ways and shows busy blocks only.
- **Student IDs** are never stored. Verification uses university email domains (KNUST: `st.knust.edu.gh`, to be confirmed).

## Mobile performance rules

Cursor pagination everywhere, server-side image variants (thumb/medium/full, WebP), lazy media, offline-tolerant empty and error states, and a payload budget per feed page.

## Environments

Local: `docker compose up -d` for Postgres, Redis and Mailpit. Production target to be decided in the deployment plan.

Note: the blueprint says Nuxt 3. The scaffold uses Nuxt 4 (current stable), and its APIs are close enough that the plan holds.
