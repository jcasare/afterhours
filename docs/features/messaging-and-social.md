# Messaging, Friends and Gen Z Features

Students already live in WhatsApp and Snapchat. Messaging inside the app keeps the conversations that start on the feed, at events and in clubs from leaving. The rest of this spec covers the social layer around it: friends, close friends, Moments, status and profile music.

What we deliberately leave out is listed at the end.

## 1. Messaging

### Conversations

- **Direct messages** between two students.
- **Group chats** up to 50 people, with a name, photo and admins.
- **Club chats** (with Clubs in Phase 2): one chat per club, plus optional channels such as Announcements and General. Announcements are admin-only posting.
- **Message requests:** a message from someone you don't follow, or who isn't on your campus, lands in Requests. Accept, delete or block. Who can message you follows the `allow_messages_from` privacy setting (everyone, campus, followers, nobody).

### Messages

- Text with links (link previews), emoji and replies to a specific message.
- Photos (same pipeline as posts: re-encoded, EXIF stripped).
- **Voice notes** up to 2 minutes, with waveform and playback speed. Voice notes are how much of Ghana talks on WhatsApp.
- Shares of posts, events, clubs and profiles as rich cards.
- Reactions (same five emoji as posts), edit within 15 minutes, delete for everyone.
- Typing indicator, delivered and read state. Read receipts can be turned off.
- Mute, pin, archive.

### Safety

- Photos and voice notes in a request stay hidden until the request is accepted.
- New accounts (under 24 hours, or unverified campus) are limited to a few new conversations per day.
- Report a message or a whole conversation. Reports include the reported messages for moderators, and nothing else from the chat.
- Block from inside the chat. Blocking ends the conversation for both sides, as everywhere else.
- Link warnings for known scam patterns (fake MoMo requests, "send me your code").
- **Not end-to-end encrypted in the MVP.** Messages are encrypted in transit and at rest, and staff can read them only through the reports flow, which is audit-logged. End-to-end encryption needs a separate design for moderation, so we say this plainly in the privacy policy.

### Technical shape

| Concern | Decision |
| --- | --- |
| Realtime | Laravel Reverb (WebSockets), moved up from the bus phase to ship with messaging. Private channel per conversation. Clients fall back to polling when the socket drops |
| Delivery | Send is an HTTP request with a client-generated id, so retries never duplicate. Socket events push new messages, edits, reactions, typing and read state |
| Offline | The app queues outgoing messages and shows sending, sent and failed states, with tap-to-retry |
| Push | Notification per message, grouped per conversation, muted conversations silent. Request previews hide content |
| Storage | `messages` partitioned by month. Voice notes stored as AAC, with a waveform computed on upload |
| Unread counts | Per participant `last_read_message_id`; the inbox badge is computed, not counted row by row |

## 2. Friends and the social graph

Follows already exist. On top of them:

- **Followers and following lists** on every profile, searchable.
- **Friends = mutual follows.** Shown as a "Friends" label on profiles, and used for suggestions and Moments.
- **Private accounts:** follows become follow requests that need approval.
- **Close friends:** a private list for sharing Moments with fewer people. Nobody is told whether they're on it.
- **People you may know:** same hall, programme and year, mutual friends, shared clubs. Always shows why ("3 mutual friends").
- **Contacts matching (opt-in):** find friends from your phone contacts. Phone numbers are hashed on the device and never stored as a contact list.

## 3. Gen Z features

| Feature | What it is | Why it works | Guardrails |
| --- | --- | --- | --- |
| **Moments** | Photo or short text story that disappears after 24 hours. Share to everyone on campus, friends, or close friends. Replies and reactions go to DMs | Low-pressure sharing; the main daily habit on Snapchat and Instagram | Screenshot notice on close-friends Moments; same moderation and reporting as posts |
| **Status** | One line plus an emoji on your profile and in chats, like "📚 cramming for Calc" or "🍛 at Pent food court". Clears after 24 hours | Lightweight presence without tracking location | Free text only, never a live location; venue names are only what the student types |
| **Profile song** | Pin a song to your profile from Spotify, Apple Music, Audiomack or Boomplay (link with preview) | Identity and taste, big with Gen Z; Audiomack and Boomplay matter in Ghana | Link out only, no audio hosting |
| **Friend sparks** | A small count of days in a row you and a friend both messaged or reacted | Gentle social glue | No "you'll lose it" alerts, no streak-loss notifications, paused in exams, visible only to the two friends |
| **Compliment polls** | Already planned with the Daily Drop: anonymous, compliment-only polls about friends | Positive anonymous fun | Compliment-only options, rate limited, moderated |
| **Shareable cards** | Profile, Moment and Daily Drop cards that share to WhatsApp Status and Instagram Stories | Growth: every share is an invite | Cards never include private info |

## What we are not building, and why

- **Live location or "friends on a map".** On a campus this creates real stalking and safety risks, and status covers the social need.
- **Anonymous DMs.** The main channel for harassment in anonymous apps.
- **Public follower-count leaderboards.** Pressure without connection.

## Data model

| Table | Key columns | Notes |
| --- | --- | --- |
| conversations | id, type (direct, group, club), title, photo_media_id, club_id, last_message_at | `direct` pairs are unique |
| conversation_participants | conversation_id, user_id, role (member, admin), state (active, requested, left), last_read_message_id, muted_until, pinned_at, archived_at | `requested` holds message requests |
| messages | id, conversation_id, sender_id, client_id, type (text, photo, voice, share), body, media_id, reply_to_id, shared (morph), edited_at, deleted_at, created_at | Unique `(sender_id, client_id)` makes sends idempotent |
| message_reactions | message_id, user_id, type | One per user per message |
| follow_requests | requester_id, target_id, created_at | Private accounts only |
| close_friends | user_id, friend_id | Never exposed to the friend |
| moments | id, author_id, campus_id, audience (campus, friends, close_friends), media_id, body, expires_at | Removed by a scheduled job after expiry |
| moment_views | moment_id, viewer_id, viewed_at | Author sees who viewed |
| statuses | user_id, emoji, text, expires_at | One per user |
| profile_songs | user_id, provider, url, title, artist, artwork_url | |
| friend_sparks | user_a_id, user_b_id, count, last_day | Updated by a daily job |
| contact_hashes | user_id, hash | Only for opt-in matching; deleted when turned off |
