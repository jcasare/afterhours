# Progress Log

Spec: [PLAN.md](PLAN.md) (text of the original blueprint .docx in `docs/`).

## 2026-11-22 · Phase 0 (branch `phase-0/discovery`)

Decisions: launch campus KNUST. MVP is API + Expo mobile + Nuxt public club/event pages. Filament for staff admin, organiser tools in Nuxt.

Done:

- pnpm monorepo: `apps/api` (Laravel 12, Sanctum, Filament 4, Pest, predis), `apps/web` (Nuxt 4), `apps/mobile` (Expo SDK 58), `packages/api-client` (openapi-typescript + openapi-fetch).
- Versioned API at `/api/v1`, `GET /meta` serves the brand name from `APP_NAME` so no client hardcodes it. Pest test passing.
- Nuxt `useApi` / `useAppMeta` composables. Expo `app.config.ts` reads name, slug and bundle IDs from env.
- `docker-compose.yml` for Postgres 17, Redis 7, Mailpit.
- Docs: ARCHITECTURE, ERD, PERMISSIONS, NAVIGATION, BACKLOG, DESIGN, `docs/api/openapi.yaml`.
- Verified: `./vendor/bin/pest` and `pnpm -r typecheck` pass.

Known gaps:

- Migrations run cleanly against the Docker Postgres. Tests still use in-memory SQLite.
- Node 24.7 is below Nuxt's supported 24.11. Upgrade Node.
- Filament panel is installed but `User` does not implement `FilamentUser` yet (backlog 1.8).
- KNUST student email domain unconfirmed.

## 2026-11-22 · Design system + transit research

- Research report: [docs/research/design-systems-and-transit.md](docs/research/design-systems-and-transit.md).
- Chosen: DTCG tokens (Style Dictionary) as the shared layer, Nuxt UI v4 on web, React Native Reusables + NativeWind on mobile, Figma MCP + Code Connect for handoff.
- `.mcp.json` registers the official Nuxt UI, Nuxt and Expo MCP servers.
- Campus bus scheduling and tracking added: Transit domain, GTFS-aligned schema in ERD, separate driver app, Reverb realtime, MapLibre maps, Bus tab, backlog 3.T1 to 3.T9, PLAN.md amended.
- Open: KNUST Transport Unit partnership, stop data, driver devices.

## 2026-11-22 · Design system (branch `feature/design-tokens`)

- `packages/design-tokens`: DTCG 2025.10 tokens (OKLCH palette, light/dark roles, type, radius, motion) built by Style Dictionary 5 into Tailwind v4 palette CSS, Nuxt UI mapping CSS, Uniwind theme CSS, TS tokens and a Filament palette. Root `postinstall` builds it.
- Accessibility gate: 64 WCAG 2.2 AA contrast checks across both modes (`pnpm test`). It caught light-mode error text at 4.41:1, fixed.
- Web: Nuxt UI v4 themed from tokens, Bricolage Grotesque via Nuxt Fonts, `/design` reference page.
- Admin: Filament uses the token palette and font.
- Mobile: Uniwind (Tailwind v4) + React Native Reusables (button, text, card, badge, input, switch), restyled to 48dp targets with no card chrome. Weight classes map to font files. Shared `motion` (Reanimated + tokens, reduced motion) and `haptics` helpers. `DesignPreview` screen. Android export bundles (3.6MB, only the 7 fonts in use).
- Research: [retention playbook](docs/research/retention-playbook.md) and [ranking + churn engine](docs/research/recommendation-engine.md), folded into BACKLOG and PLAN.md.
- Verified: token tests 64/64, `pnpm typecheck` across all packages, Pest.

Known gaps:

- Not yet viewed on a physical Android device. Font rendering and haptics need a device check.
- Browser visual check skipped (Chrome extension not connected). CSS output verified instead.

## 2026-11-22 · Identity + campus (branch `feature/identity-campus`)

- Passwordless sign-in: phone or email codes, sign-in by username (code to the account phone, else email, masked hint), Google ID tokens verified against Google JWKS. Hashed codes, 60 s cooldown, 5-attempt burn, per-destination and per-IP limits.
- Campus: campuses, email domains, memberships. Campus-domain email or Google verifies automatically; otherwise a campus email code. KNUST seeded with `st.knust.edu.gh` (assumed).
- Usernames: Snapchat-style suggestions from the name, availability check, reserved names including the brand.
- Admin: Filament campus resource, staff-only panel, `php artisan staff:create`.
- Mobile: Expo Router with guarded groups (auth, onboarding, tabs). Sign-in (phone, email, username), 6-digit code with autofill and resend timer, onboarding campus → name → vibes → claim your @ with celebration, Home, You, campus verification modal, honest placeholders for Discover, Bus, Clubs.
- Tests: 47 Pest tests on Postgres (`afterhours_test`), including Google token signature, audience, issuer and expiry checks. Mobile type-checks and bundles for Android (4.4 MB JS).
- Local DB was reset with `migrate:fresh` for ULID ids. Recreate an admin with `staff:create`.

Known gaps:

- Google sign-in needs a development build and OAuth client IDs (`GOOGLE_CLIENT_IDS`). Sign in with Apple required before iOS review.
- SMS goes to the log until a Ghanaian gateway driver (Arkesel, Hubtel or mNotify) is chosen.
- Web login pages and Sanctum SPA cookies not started. Avatar upload and admin audit log pending.
- Not yet run on a device or emulator.

## 2026-11-23 · Timetable and calendar planned (branch `docs/timetable-calendar`)

- New spec [docs/features/timetable-calendar.md](docs/features/timetable-calendar.md): personal timetable with one-off changes, copy a coursemate's timetable by link or QR, academic calendar, exams and deadlines, Today and Week agenda, reminders, ICS subscription, next-class widget and leave-now bus ETAs, opt-in "free together".
- Backlog 3.C1 to 3.C9 (ships with the Phase 3 release), Academics domain, ERD, navigation (Home "Now and next", Calendar from the Home header, Filament Academics), permissions, retention playbook and PLAN.md amended.
- Open: KNUST Registry timetable data, venue codes, launch semester academic calendar.

## 2026-11-23 · Feed (branch `feature/feed`)

- API: posts, photo uploads (WebP variants, EXIF stripped, avatar crops), feed tabs, reactions, one-level comments, follows, blocks, reports, interaction signals, profiles. Unseen posts return 404. Enforced morph map.
- Moderation: Filament reports queue with badge, remove content, suspend account (revokes tokens), dismiss; resolving closes duplicate reports.
- Sign in with Apple: generalised OIDC verifier for Google and Apple, nonce replay check, first-sign-in name. Buttons with official marks, disabled in Expo Go.
- Mobile: Home feed (FlashList, tabs, pull to refresh, skeletons, caught-up marker, impressions batching), post card (double-tap fire burst, long-press reaction picker, report/block/delete sheet), composer (on-device resize to JPEG, background uploads with retry, audience chips), post detail with threaded comments, profiles with optimistic follow, avatar upload, low-data mode.
- Dev: `pnpm dev` runs API, queue, logs, web and watchers for tokens and API types.
- Verified: 81 Pest tests, 64 token tests, type-check across all packages, Android bundle 4.9 MB.

Known gaps:

- Not yet exercised end to end on a device. Apple and Google need a development build with real client IDs (`APPLE_CLIENT_IDS`, `GOOGLE_CLIENT_IDS`, `EXPO_PUBLIC_GOOGLE_*`).
- Media is stored on the local public disk; switch `MEDIA_DISK` to S3 + CDN before launch.
- For You is chronological campus until ranking v1. Admin audit log and web login still pending.

## 2026-11-23 · Messaging and social planned (branch `docs/messaging-social`)

- New spec [docs/features/messaging-and-social.md](docs/features/messaging-and-social.md): DMs, groups, club chats, requests, voice notes, shares, safety; followers, friends, private accounts, close friends, suggestions; Moments, status, profile songs, friend sparks; explicit exclusions (live location, anonymous DMs).
- Backlog 2.M1 to 2.M8, 2.F1 to 2.F2, 2.G1 to 2.G4. Reverb moves to Phase 2. ERD, architecture, navigation, permissions, retention playbook and PLAN.md amended.

## 2026-11-23 · Profiles complete (branch `feature/profile-complete`)

- Edit profile (name, username with live check, bio, vibes, profile and message audiences), followers and following lists with search, Friends and Follows you labels, profile visibility enforced. 87 Pest tests.

## 2026-11-23 · Study Hub planned (branch `docs/study-hub`)

- New spec [docs/features/study-hub.md](docs/features/study-hub.md): programmes and curricula, course pages, past questions bank with review and takedowns, course tips (never lecturer ratings), discussion, study groups, resources, course reps, mentors later.
- Backlog 3.S1 to 3.S9 with the Phase 3 release. ERD, architecture, navigation, permissions, retention playbook and PLAN.md amended.

## 2026-11-23 · Security hardening (branches `fix/security-hardening`, `feature/two-step`)

- Suspensions enforced per request; suspended content hidden everywhere. SMS limited to allowed countries; normalised per-destination limits; global API limit; 180-day tokens pruned daily.
- Uploads: decompression-bomb guard, orphan pruning. Production refuses to boot with unsafe config. CORS restricted, security headers, no-store API responses.
- Staff 2-step: opt-in authenticator app with snoozable banner, enforceable with `STAFF_MFA_REQUIRED`, off locally.
- Student 2-step: recovery contacts, opt-in second step on untrusted devices (other contact's code or backup code), trusted devices, device list with remote sign-out, new-device emails, snoozable SIM-swap nudge, Security screen.
- Account deletion in the app with counts corrected. Photo uploads fixed for Expo's fetch. Sign-out clears image cache; release builds require HTTPS.
- [SECURITY.md](SECURITY.md): threat model, controls, known gaps, production checklist.
- Verified: 108 Pest tests, 64 token tests, type-check across packages, Android bundle.

## 2026-11-23 · App lock (branch `feature/app-lock`)

- Opt-in Face ID / Touch ID / fingerprint with a 4-digit PIN fallback, lock on launch and after 0, 1, 5 or 15 minutes away, app-switcher privacy cover, sign-out after 5 wrong PINs, Gen Z lock screen with shake and haptics. Settings in Security. Sticker component replaces emoji on security screens.

## 2026-11-23 · Notifications (branch `feature/notifications`)

- Grouped activity (reactions, comments, replies, follows), never self or across blocks, pruned after 90 days.
- Push via Expo: device-scoped tokens, per-type switches, quiet hours (10pm to 7am default), daily cap of 20, one ping per group per 10 minutes, dead tokens cleared, tokens move with shared phones.
- Mobile: bell with unread badge on Home, Activity screen with contextual permission card, ask after first post, tap-to-open routing (including cold start), app icon badge, Notifications settings.
- Push tokens need an EAS project (`eas init`, then `EAS_PROJECT_ID`); Android needs a development build (Expo Go on Android cannot receive pushes).
- Verified: 119 Pest tests, type-check, Android bundle.

## 2026-11-23 · Messaging (branch `feature/messaging`)

- API: direct and group chats, message requests by the recipient's audience (capped at 5, media hidden until accepted), blocks, idempotent sends, replies, reactions, delete for everyone, read markers, unread counts, mute, accept, leave, polling with `after`, reports on messages.
- Photos and videos: videos up to 30 s probed with ffprobe, poster made in PHP, transcoded to H.264 720p in the background, originals dropped.
- Pushes: mutes, messages switch, quiet hours, per-chat collapse; requests never preview.
- Mobile: inbox with Chats and Requests, chat screen with instant sending and retry, photo and video bubbles with processing state, full-screen viewer and player, long-press reactions, reply, copy, delete, report; Message button on profiles; chat badge on Home.
- EAS project `@iscript-systems/afterhours` set via `EAS_PROJECT_ID` and `EXPO_OWNER`.
- Verified: 131 Pest tests (including a real ffmpeg transcode), type-check, Android bundle.
- Realtime is polling (3 s in a chat, 15 to 20 s for the inbox) until Reverb; typing indicators and voice notes come with it.

## 2026-11-23 · Hashtags and mentions (branch `feature/hashtags`)

- API: unicode hashtags (tone marks included) linked to posts, tag pages (top, recent), trending per campus by distinct people over 48 hours, tag and people search, staff can hide tags; @mentions in posts and comments notify only people who can see the post; mentions push switch.
- Mobile: tappable #tags and verified @mentions in posts and comments, @ and # suggestion strip in the composer and comment box, tag pages, Discover with trending and search, comments refresh every 5 s while open (stopgap until realtime), chat empty state fixed.
- Verified: 139 Pest tests, parser parity check, type-check, Android bundle.

## 2026-11-23 · Voice notes (branch `feature/voice-notes`)

- API: voice notes on comments and chats, capped at 30 s, converted to mono AAC with metadata stripped and a waveform stored; comments can be voice-only; pushes and previews say "Voice note".
- Mobile: hold-free recorder (tap mic, cancel or send, auto-stops at 0:30), waveform player with 1x, 1.5x and 2x speed, plays in silent mode, inbox preview, microphone permission text.
- Verified: 145 Pest tests, type-check, Android bundle.

## 2026-11-23 · App updates planned (branch `docs/app-updates`)

- Spec for OTA updates, a version check endpoint with soft and hard update levels, update prompts, and staff-managed releases with an optional push to old builds. Backlog 3.U1 to 3.U4.

## 2026-11-23 · Realtime chat (branch `feature/realtime-chat`)

- API: Laravel Reverb with token-authenticated private channels (inbox, chat, typing) and a public post-removal channel. Events carry ids only; a socket outage never fails a request.
- Mobile: live messages, reactions, deletes and reads; inbox updates instantly; polling only while the socket is down; catch-up after reconnect; refetch on app foreground and when signal returns; deleted posts vanish from open feeds.
- The Peek typing indicator: avatar peeks over the composer, draft bubble stretches with draft length, dots bounce to the sender's real keystrokes, "rewriting…" and "writing an essay" states, live voice waveform while recording, one soft haptic when someone starts. Reciprocal "Show when I'm typing" setting.
- Tap feedback: shared `Tap` (spring press and haptic on release) on menus, back buttons, rows and post actions; posts are now separate cards with a gap.
- Verified: 149 Pest tests, end-to-end socket check (message to open chat in about 235 ms, typing whisper, channel refusal), type-check, iOS bundle.
- Fixes after device testing: React Native Pusher import crash (falls back to polling if realtime fails); typing peek state moved outside React so only the peek re-renders, with a 900 ms linger and an animated spacer; chats always open at the newest message; pull-to-refresh spinner only on a real pull; profile layout overlaps.
- Inbox typing indicator parked as backlog O.1.

## 2026-11-23 · Local test crowd (branch `feature/dev-seeder`)

- `php artisan dev:seed --for=<your username> [--fresh]`: 12 KNUST students with bios and vibes, a follow graph, 18 posts with hashtags, comments and reactions spread over three days, three DMs, a group chat and a message request aimed at your account, plus activity on your own posts. Runs through the real actions; push and broadcasts are muted; local only.
- Seeded people sign in with `handle@st.knust.edu.gh` (dots and underscores dropped); codes land in Mailpit.
- `pnpm share`: Cloudflare quick tunnels for the API and Reverb, points both .env files at them, starts Metro with `--tunnel`, restores the .env files on exit (or on the next run after a crash). Needs `brew install cloudflared`.
- Verified: 152 Pest tests.

## Next

Clubs (Phase 2).
