# MVP Backlog

Each item ships as a vertical slice: migration, model, policy, action, endpoint, OpenAPI update, client screen, tests. Priority order top to bottom.

## Phase 1: Foundation

| # | Story | Acceptance criteria |
| --- | --- | --- |
| 1.1 | Campus model + KNUST seed | Campus and email domain tables. Seeder creates KNUST from `LAUNCH_CAMPUS_SLUG`. Filament resource for staff. |
| 1.2 | Sign up / login (email + password) | Token for mobile, cookie for web. Rate limited. Validation errors in a consistent JSON shape. |
| 1.3 | Campus email verification | OTP sent to a campus-domain email. Membership marked verified. Unverified users can browse public pages only. |
| 1.4 | Profile + username | Unique case-insensitive username, avatar upload via signed URL, privacy settings. |
| 1.5 | Feed: create and list posts | Text and image posts, cursor pagination, campus scoping, For You / Following / My Campus. |
| 1.6 | Reactions + comments | One reaction per user per post, comment thread one level deep, counts cached. |
| 1.7 | Report + block | Report any post, comment or user. Blocks hide content both ways. Reports appear in Filament queue. |
| 1.8 | Staff access to Filament | `is_staff` gate, audit log for admin actions. |

## Phase 2: Engagement

Clubs (create, review, join policies, roles), club spaces, polls, Daily Drop scheduling, anonymous posts with audit table, Discover search, push notifications.

## Phase 3: Release

Expo builds (Android first), public Nuxt club/event pages with OG previews, deep links.

## Phase 4: Events

Event publishing for approved clubs, free RSVP, Paystack ticketing with webhook confirmation, ticket wallet, QR check-in in organiser tools.

## Open questions

- Confirm the KNUST student email domain and whether every student has access to it.
- Confirm Paystack merchant onboarding for ticket sales and the platform's commission model.
- Moderation staffing: who handles reports and in what response time.
- Brand name and domain (kept env-driven until confirmed).
- Legal review of Ghana Data Protection Act obligations before launch.
