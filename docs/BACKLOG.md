# MVP Backlog

Each item ships as a vertical slice: migration, model, policy, action, endpoint, OpenAPI update, client screen, tests. Priority order top to bottom.

## Phase 1: Foundation

| # | Story | Acceptance criteria |
| --- | --- | --- |
| 1.1 | Campus model + KNUST seed | ✅ Campus, email domain and membership tables, KNUST seeded (domain `st.knust.edu.gh` assumed), Filament campus admin. |
| 1.2 | Passwordless sign-in | ✅ Phone/email codes, username sign-in, Google. Hashed codes, 60 s cooldown, 5 attempts, per-destination limits. Apple sign-in and a Ghanaian SMS driver still to add. |
| 1.3 | Campus email verification | ✅ Code to a campus-domain email marks membership verified. Campus-domain sign-in (email or Google) verifies automatically. |
| 1.4 | Profile + username | ✅ Handle suggestions, availability, reserved names, interests, privacy settings, avatar upload (square WebP). |
| 1.5 | Feed: create and list posts | ✅ Text and photo posts (up to 4, WebP variants, EXIF stripped), audience, campus scoping, For You / Following / Campus with cursor pagination. For You is the campus feed until ranking v1. |
| 1.6 | Reactions + comments | ✅ Five reactions with double-tap fire, one-level threads, cached counts, optimistic UI. |
| 1.7 | Report + block | ✅ Report posts, comments and accounts. Blocks hide content and profiles both ways and remove follows. Filament queue with remove, suspend and dismiss. |
| 1.8 | Staff access to Filament | ✅ Panel gated on `is_staff`, `staff:create` command. Audit log for admin actions still to do. |

### Phase 1 experience bar

Applies to every Phase 1 story. Detail in [research/retention-playbook.md](research/retention-playbook.md).

- Campus preview before signup (feed + next bus visible, sign up to act).
- Optimistic reactions and comments, skeleton loaders, cached feed on launch.
- Haptics and motion tokens on every primary action.
- Low-data mode: tap-to-load images, no autoplay on mobile data.
- Log impressions and actions to `interaction_events` from the first feed release, so ranking has data when Phase 2 starts.

## Phase 2: Engagement

Ranking v1 ([recommendation-engine.md](research/recommendation-engine.md)): `interaction_events` logging from Phase 1, weighted meaningful-action scoring with freshness and affinity, diversity and exploration re-ranking, "why am I seeing this", rules-based churn risk with capped win-back nudges, A/B flags with holdouts. ML ranking (LightGBM) once daily events reach about 50k.

Retention features added: time-boxed Daily Drop with answer-to-unlock and WhatsApp/Instagram result cards, gentle streaks with automatic freezes, compliment-only anonymous polls, hall/programme/club friend suggestions, capped and ranked notifications with quiet hours.

Clubs (create, review, join policies, roles), club spaces, polls, Daily Drop scheduling, anonymous posts with audit table, Discover search, push notifications.

### Messaging and friends (Phase 2)

Spec: [features/messaging-and-social.md](features/messaging-and-social.md).

| # | Story | Acceptance criteria |
| --- | --- | --- |
| 2.M1 | Realtime foundation | Laravel Reverb with private conversation channels, authenticated by Sanctum token. Polling fallback. Moved up from Phase 3b. |
| 2.M2 | Direct messages | Text, replies, reactions, edit (15 min), delete for everyone. Idempotent send with client ids. Sending, sent, failed and read states. Offline queue with retry. |
| 2.M3 | Message requests | Messages from outside `allow_messages_from` land in Requests. Media hidden until accepted. Accept, delete, block. |
| 2.M4 | Photos and voice notes | Photos through the media pipeline. Voice notes up to 2 min, AAC, waveform, playback speed. |
| 2.M5 | Group chats | Up to 50 members, name, photo, admins, add and remove, leave. |
| 2.M6 | Inbox and notifications | Inbox with unread badges, mute, pin, archive. Grouped push notifications; request previews hide content. |
| 2.M7 | Shares in chat | Send posts, events, clubs and profiles as rich cards. |
| 2.M8 | Chat safety | Report message or conversation, new-account limits, scam link warnings, block from chat. |
| 2.F1 | Followers and friends | Followers and following lists, mutual follows shown as Friends, private accounts with follow requests. |
| 2.F2 | People you may know | Hall, programme, year, mutuals and shared clubs, with the reason shown. Opt-in contact matching with on-device hashing. |
| 2.G1 | Moments | 24-hour photo or text stories to campus, friends or close friends. Replies and reactions go to DMs. Viewers list. |
| 2.G2 | Close friends | Private list, never revealed to members. |
| 2.G3 | Status | One line plus emoji, clears after 24 hours, shown on profile and in chats. Never a location. |
| 2.G4 | Friend sparks | Day count between two friends. No loss alerts, paused in exams, private to the pair. |

Club chats ship with Clubs (2.M9).

## Design system (runs alongside Phase 1)

| # | Story | Acceptance criteria |
| --- | --- | --- |
| D.1 | `packages/design-tokens` | DTCG 2025.10 JSON with primitive and semantic layers, Style Dictionary build emits CSS `@theme`, Uniwind theme CSS, TS tokens and a Filament palette. Contrast check in CI. |
| D.2 | Nuxt UI themed from tokens | No default Nuxt UI look left: radius, colour, type, motion overridden. |
| D.3 | RN Reusables + Uniwind in mobile | Core set (button, input, sheet, card, avatar, tabs) restyled from tokens. Light and dark. |
| D.4 | Content components | Post card, club card, event card, bus ETA card on both platforms, matching. |

## Phase 3: Release + static transit

Expo builds (Android first), public Nuxt club/event pages with OG previews, deep links.

| # | Story | Acceptance criteria |
| --- | --- | --- |
| 3.T1 | Transit data model + Filament admin | Routes, stops, shapes, calendars, trips editable by transit staff. Stops placed on a map. |
| 3.T2 | Timetables in app | Bus tab shows routes, stops and scheduled next departures. Cached offline. |
| 3.T3 | Service alerts | Staff publish alerts. Shown as a banner and sent as push to stop subscribers. |

### App updates (ships with the Phase 3 release)

Spec: [features/app-updates.md](features/app-updates.md).

| # | Story | Acceptance criteria |
| --- | --- | --- |
| 3.U1 | OTA updates | `expo-updates` with EAS Update channels (preview, production), fingerprint `runtimeVersion`, applied on next launch. |
| 3.U2 | Version endpoint + headers | `GET /app/version` returns latest, minimum and level. App version headers on every request; below minimum returns 426. Device versions stored. |
| 3.U3 | Update prompts | Soft banner (once per 3 days per version), hard update screen, What's new sheet after updating. |
| 3.U4 | Releases in Filament | Staff add releases, see devices per version, publish quietly or with one push to old builds, raise the minimum with a second confirmation. |

### Timetable and calendar (ships with the Phase 3 release)

Spec: [features/timetable-calendar.md](features/timetable-calendar.md).

| # | Story | Acceptance criteria |
| --- | --- | --- |
| 3.C1 | Semesters, academic dates and venues | Staff manage semesters, academic dates and venues in Filament. Venues have map pins and an optional nearest bus stop. |
| 3.C2 | Personal timetable | Add courses (catalogue suggestions by code) and weekly sessions with venue and kind. Sessions stop at the end of teaching weeks. Works offline. |
| 3.C3 | Session changes | Cancel or move a single session without editing the weekly pattern. |
| 3.C4 | Today and Week agenda | Classes, academic dates and RSVP'd events in one view. "Now and next" card on Home with a countdown. |
| 3.C5 | Copy a coursemate's timetable | Share link and QR code import every course and session in one tap. Links expire and can be revoked. |
| 3.C6 | Reminders | Class reminders (default 15 min, per-course off switch, quiet hours). Exam reminders the day before and an hour before. |
| 3.C7 | Exams and deadlines | Exam entries with venue, seat and countdown. Personal deadlines linked to a course. |
| 3.C8 | Calendar subscription | Private, resettable ICS feed for Google Calendar and Apple Calendar. |

### Study Hub (ships with the Phase 3 release)

Spec: [features/study-hub.md](features/study-hub.md). Shares the course catalogue with the timetable.

| # | Story | Acceptance criteria |
| --- | --- | --- |
| 3.S1 | Programmes and curricula | Staff manage colleges, departments, programmes and programme courses in Filament. Course catalogue shared with the timetable. |
| 3.S2 | "What do you study?" | Optional onboarding and profile step for programme, level and entry year. Private by default. Personalises course suggestions. |
| 3.S3 | Course pages | Overview, past questions, tips, discussion and coursemates (opt-in) per course code. |
| 3.S4 | Past questions upload and review | PDF or photos (combined on device), tagged by year, semester and type. Filament review queue, duplicate check, "leaked or unreleased" report hides at once, takedown process. |
| 3.S5 | Past question discussion | Threaded solutions per paper, helpful votes, verified answers from course reps. |
| 3.S6 | Offline papers | Download for revision without data, storage shown. |
| 3.S7 | Course tips | Difficulty, workload, how-I-passed, tags, helpful votes, anonymous option. About the course only, never lecturers. |
| 3.S8 | Study groups | Per-course groups with chat and scheduled sessions in members' calendars. Needs Phase 2 messaging. |
| 3.S9 | Course reps | Staff appoint reps and trusted reviewers who approve papers for their courses. |

## Phase 3b: Live bus tracking

| # | Story | Acceptance criteria |
| --- | --- | --- |
| 3.T4 | Driver app | Android-only Expo app. Start/end shift, foreground-service tracking, fix every 5 to 10 s, survives app swipe-away, queues fixes offline. |
| 3.T5 | Position ingest | Batched idempotent endpoint, driver must be on an active shift, latest in Redis, history partitioned, 30-day retention job. |
| 3.T6 | Live map | MapLibre map with buses moving via Reverb, 15 s polling fallback, stale after 90 s. |
| 3.T7 | ETAs + "notify me" | Next-arrival ETA per stop, push when a bus is N minutes away within the user's time window. |
| 3.T8 | Occupancy | Driver taps Seats / Standing / Full, shown on bus and stop cards. |
| 3.T10 | Bus widget + live ETA notification | Android home-screen widget for a saved stop. Android 16 progress-style Live Update and iOS Live Activity while a watched bus approaches. |
| 3.C9 | Leave-now reminders + next-class widget | Class reminders include the next shuttle ETA when the venue has a nearest stop. Home-screen "next class" widget. |
| 3.T9 | GTFS export | Public GTFS zip + GTFS-Realtime feed, validated with the MobilityData validator. |

## Phase 4: Events

Event publishing for approved clubs, free RSVP, Paystack ticketing with webhook confirmation, ticket wallet, QR check-in in organiser tools. Partiful-style pages: who's going (friends first), comments, RSVP from the web link without the app, waitlist, host announcements.

## Optimizations

Polish on shipped features, picked up between phases.

| # | Item | Notes |
| --- | --- | --- |
| O.1 | Typing indicator in the inbox | Row preview swaps to "typing" with keystroke-driven dots, "recording a voice note 🎤" while recording, soft pulse ring on the avatar. Subscribe to `typing.{id}` only for the ~8 visible active rows (join on scroll in, leave on scroll out), reuse `TypingStore`, keep the 900 ms linger. Receive only; respects "Show when I'm typing". |

## Later

Study mentors ("Ask a Level 400"), contributor badges, revision checklists, profile songs (Spotify, Apple Music, Audiomack, Boomplay links), shareable profile and Moment cards, Semester Wrapped, official timetable import from the Registry, screenshot timetable import, opt-in "free together" with friends, classmates in the same course, hall announcements, lost and found, student marketplace.

## Open questions

- Confirm the KNUST student email domain and whether every student has access to it.
- Confirm Paystack merchant onboarding for ticket sales and the platform's commission model.
- Moderation staffing: who handles reports and in what response time.
- KNUST and SRC position on sharing past questions; existing archives (library, departments) to partner with; official programme structures and course codes; who serves as course reps at launch.
- KNUST Registry: are lecture and exam timetables published digitally, and can they be shared? Official venue names and codes, and the launch semester's academic calendar.
- KNUST Transport Unit and shuttle operators: partnership, official routes and stops, driver participation, who supplies driver phones.
- Brand name and domain (kept env-driven until confirmed).
- Legal review of Ghana Data Protection Act obligations before launch.
