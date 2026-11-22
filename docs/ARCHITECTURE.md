# Architecture

## Shape

```
apps/api      Laravel 12 modular monolith (REST /api/v1, Filament admin at /admin)
apps/web      Nuxt 4, SSR public club/event pages; full student web after MVP
apps/mobile   Expo (React Native), primary daily-use client
packages/api-client   Types generated from docs/api/openapi.yaml, typed fetch client
```

One API, one database, one set of rules. Clients never decide permissions, prices or payment state.

```mermaid
flowchart LR
  M[Expo app] -->|Bearer token| API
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
| Auth | Sanctum. Mobile uses personal access tokens, web uses SPA cookie auth. | First-party, no OAuth server needed. |
| Contract | OpenAPI spec in `docs/api/openapi.yaml` is updated in the same PR as the endpoint. Clients consume generated types. | Prevents client/server drift. |
| Admin | Filament panel for staff (moderation, campuses, inventory, orders). Club and event organiser tools live in Nuxt. | Fast internal CRUD; organisers get the product's design language. |
| Campus scoping | `campus_id` on users' memberships and on all campus content. Enforced by policies and query scopes on the server. | Multi-university from day one. |
| IDs | ULIDs for public-facing records. | Non-enumerable, sortable, URL-safe. |
| Realtime | Deferred. Polling for messages in MVP, Reverb when chat ships. | Avoids running WebSockets before it is needed. |
| Payments | Paystack (MoMo + card). Server confirms via webhook and verify call; client redirects are never trusted. | Ghana coverage. Merchant checks still pending. |
| Push | FCM through a queued notification channel. | One pipeline for Android/iOS. |

## Domains

| Domain | Owns |
| --- | --- |
| Identity | users, auth tokens, profiles, privacy settings, blocks |
| Campus | campuses, email domains, campus memberships, verification |
| Social | posts, media, reactions, comments, bookmarks, follows, polls, Daily Drop |
| Clubs | clubs, roles, memberships, join requests, club posts |
| Messaging | conversations, participants, messages, message requests |
| Events | events, ticket types, RSVPs, tickets, check-ins |
| Commerce | products, inventory, carts, orders, fulfilment |
| Payments | payment intents, provider transactions, webhooks, refunds |
| Notifications | device tokens, notification preferences, delivery |
| Moderation | reports, moderation actions, appeals, anonymous author audit |

Cross-domain calls go through Actions or domain events, never through another domain's tables directly.

## Privacy by design

- **Commerce isolation.** Orders reference `user_id` only. No social table joins to commerce. Recommendation code has no read access to commerce.
- **Anonymous posts.** `posts.author_id` is null for anonymous posts. The real author is stored in `anonymous_post_authors`, readable only through a gated Filament action that writes an audit log entry.
- **Notification copy.** Order notifications use neutral wording ("Your order is ready for pickup") with no product names.
- **Student IDs** are never stored. Verification uses university email domains (KNUST: `st.knust.edu.gh`, to be confirmed).

## Mobile performance rules

Cursor pagination everywhere, server-side image variants (thumb/medium/full, WebP), lazy media, offline-tolerant empty and error states, and a payload budget per feed page.

## Environments

Local: `docker compose up -d` for Postgres, Redis and Mailpit. Production target to be decided in the deployment plan.

Note: the blueprint says Nuxt 3. The scaffold uses Nuxt 4 (current stable), and its APIs are close enough that the plan holds.
