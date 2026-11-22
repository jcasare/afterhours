# Data Model

MVP tables (Phases 1 to 4). Commerce is listed separately and has no foreign keys into social tables.

```mermaid
erDiagram
  users ||--o{ campus_memberships : has
  campuses ||--o{ campus_memberships : has
  campuses ||--o{ campus_email_domains : verifies
  users ||--|| profiles : has
  users ||--o{ posts : writes
  posts ||--o| anonymous_post_authors : "audit only"
  posts ||--o{ post_media : has
  posts ||--o{ comments : has
  posts ||--o{ reactions : has
  posts ||--o| polls : has
  polls ||--o{ poll_options : has
  poll_options ||--o{ poll_votes : has
  users ||--o{ follows : follows
  users ||--o{ blocks : blocks
  campuses ||--o{ clubs : hosts
  clubs ||--o{ club_memberships : has
  users ||--o{ club_memberships : joins
  clubs ||--o{ club_join_requests : receives
  campuses ||--o{ daily_drops : schedules
  daily_drops ||--o{ posts : "responses"
  clubs ||--o{ events : organises
  events ||--o{ ticket_types : offers
  ticket_types ||--o{ tickets : issues
  users ||--o{ tickets : holds
  tickets ||--o| check_ins : scanned
  users ||--o{ reports : files
  reports ||--o{ moderation_actions : resolves
  users ||--o{ device_tokens : registers
```

## Core tables

| Table | Key columns | Notes |
| --- | --- | --- |
| users | id (ulid), email, username (unique, citext), password, email_verified_at, is_staff, status | `status`: active, suspended, deleted |
| profiles | user_id, display_name, bio, avatar_path, interests (jsonb), visibility, allow_messages_from | `visibility`: public, campus, followers |
| campuses | id, slug, name, short_name, city, is_active | KNUST seeded first |
| campus_email_domains | campus_id, domain | Verification by email domain |
| campus_memberships | user_id, campus_id, verified_at, is_primary | One primary campus per user |
| posts | id, campus_id, author_id (nullable), club_id (nullable), daily_drop_id (nullable), type, body, audience, is_anonymous, status, counts (cached) | `type`: text, media, poll, question. `audience`: public, campus, club, followers |
| anonymous_post_authors | post_id, user_id, created_at | Restricted. Reads are audit-logged |
| post_media | post_id, path, kind, width, height, duration_ms, variants (jsonb) | |
| comments | id, post_id, author_id, parent_id, body, status | One level of nesting |
| reactions | user_id, reactable (morph), type | Unique per user per target |
| bookmarks, follows, blocks | composite keys | |
| polls / poll_options / poll_votes | closes_at; label, position; unique vote per user | |
| daily_drops | campus_id, prompt, kind, allows_anonymous, publishes_at, closes_at, sponsor_label | Sponsored drops must carry a label |
| clubs | id, campus_id, handle, name, category, description, rules, logo_path, cover_path, join_policy, visibility, status | `join_policy`: open, request, invite |
| club_memberships | club_id, user_id, role, joined_at | `role`: founder, president, admin, moderator, member |
| club_join_requests | club_id, user_id, status, message | |
| events | id, club_id, campus_id, title, description, poster_path, venue, starts_at, ends_at, capacity, status, visibility | Approved organisers only |
| ticket_types | event_id, name, price_minor, currency, quantity, sales_start/end | `price_minor` = 0 for RSVP |
| tickets | id, ticket_type_id, user_id, code (signed), status, payment_id (nullable) | QR encodes signed code |
| check_ins | ticket_id, scanned_by, scanned_at | |
| reports | reporter_id, reportable (morph), reason, details, status | |
| moderation_actions | report_id, actor_id, action, note | |
| audit_logs | actor_id, action, subject (morph), meta (jsonb), ip | Moderation, payments, admin |
| device_tokens | user_id, token, platform, last_seen_at | |
| notification_preferences | user_id, channel, type, enabled | |

## Transit (GTFS-aligned)

Field names follow GTFS so a standard feed can be exported later.

```mermaid
erDiagram
  campuses ||--o{ transit_routes : runs
  transit_routes ||--o{ transit_trips : schedules
  transit_routes ||--o{ transit_route_stops : "ordered stops"
  transit_stops ||--o{ transit_route_stops : on
  transit_trips ||--o{ transit_stop_times : has
  transit_service_calendars ||--o{ transit_trips : "runs on"
  transit_routes ||--o| transit_shapes : follows
  transit_vehicles ||--o{ transit_shifts : drives
  users ||--o{ transit_shifts : "driver"
  transit_shifts ||--o{ transit_vehicle_positions : reports
  transit_routes ||--o{ transit_alerts : affects
  users ||--o{ transit_stop_subscriptions : watches
```

| Table | Key columns | Notes |
| --- | --- | --- |
| transit_routes | id, campus_id, short_name, long_name, color, text_color, is_active | `color` from the route's signage |
| transit_stops | id, campus_id, name, code, lat, lng, accessibility_notes | Mapped by us until the Transport Unit shares data |
| transit_route_stops | route_id, stop_id, sequence, direction | |
| transit_shapes | route_id, direction, geometry (linestring), length_m | ETA uses distance along shape |
| transit_service_calendars | id, name, weekdays (bitmask), start_date, end_date, exceptions (jsonb) | Semester, vacation, exam periods |
| transit_trips | id, route_id, calendar_id, direction, headway_secs (nullable) | Shuttles are often frequency-based, not timed |
| transit_stop_times | trip_id, stop_id, sequence, arrival_offset_secs | |
| transit_vehicles | id, campus_id, label, plate, capacity, operator_name, status | |
| transit_shifts | id, vehicle_id, driver_id, route_id, started_at, ended_at | Tracking only exists inside a shift |
| transit_vehicle_positions | shift_id, recorded_at, lat, lng, heading, speed_mps, accuracy_m, occupancy | Partitioned by day, 30-day retention. Latest per vehicle also cached in Redis |
| transit_alerts | id, campus_id, route_id (nullable), stop_id (nullable), effect, header, body, starts_at, ends_at | `effect`: delay, detour, suspended, info |
| transit_stop_subscriptions | user_id, stop_id, route_id, notify_minutes_before, days, window_start, window_end | "Tell me when it's 3 min away" |

## Study Hub

Full spec in [features/study-hub.md](features/study-hub.md). `courses` is shared with the timetable.

```mermaid
erDiagram
  campuses ||--o{ colleges : has
  colleges ||--o{ departments : has
  departments ||--o{ programmes : offers
  programmes ||--o{ programme_courses : curriculum
  courses ||--o{ programme_courses : in
  users ||--o| student_programmes : studies
  programmes ||--o{ student_programmes : enrols
  courses ||--o{ past_papers : has
  courses ||--o{ course_tips : has
  course_tips ||--o{ tip_votes : gets
  courses ||--o{ study_groups : has
  study_groups ||--o{ study_sessions : schedules
  courses ||--o{ course_resources : has
  courses ||--o{ course_roles : reps
```

## Messaging and social graph

Full spec in [features/messaging-and-social.md](features/messaging-and-social.md).

```mermaid
erDiagram
  conversations ||--o{ conversation_participants : has
  users ||--o{ conversation_participants : joins
  conversations ||--o{ messages : contains
  users ||--o{ messages : sends
  messages ||--o{ message_reactions : gets
  messages ||--o| messages : "reply to"
  users ||--o{ follow_requests : requests
  users ||--o{ close_friends : lists
  users ||--o{ moments : shares
  moments ||--o{ moment_views : seen
  users ||--o| statuses : sets
  users ||--o| profile_songs : pins
```

## Academics (timetable and calendar)

Full spec in [features/timetable-calendar.md](features/timetable-calendar.md).

```mermaid
erDiagram
  campuses ||--o{ semesters : has
  semesters ||--o{ academic_dates : contains
  campuses ||--o{ venues : has
  transit_stops ||--o{ venues : "nearest stop"
  campuses ||--o{ courses : catalogues
  users ||--o{ enrolments : takes
  courses ||--o{ enrolments : in
  semesters ||--o{ enrolments : for
  enrolments ||--o{ class_sessions : meets
  venues ||--o{ class_sessions : hosts
  class_sessions ||--o{ session_exceptions : changes
  enrolments ||--o{ exams : sits
  users ||--o{ deadlines : tracks
  users ||--o{ timetable_shares : shares
  users ||--o{ calendar_feeds : subscribes
```

Recurring sessions are expanded on read for the requested range, not stored per occurrence.

## Commerce and payments (Phase 5)

| Table | Notes |
| --- | --- |
| products, product_variants, product_images, categories | Catalogue |
| inventory_movements | Ledger, never update stock in place |
| carts, cart_items | |
| orders, order_items | `user_id`, totals in minor units, `fulfilment_method` (pickup, delivery), status |
| payments | Shared by tickets and orders. provider, reference, amount_minor, currency, status, verified_at |
| payment_webhooks | Raw payload, signature check result, processed_at. Idempotent on provider event id |

Money is always integer minor units plus an ISO currency code. Default currency GHS.
