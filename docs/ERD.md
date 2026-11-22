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
