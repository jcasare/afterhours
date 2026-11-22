# Clubs

Clubs are how students find their people. A club has a page, a feed, a member list and its own chat. Anyone verified can start one; staff review it before it goes live.

## Lifecycle

1. A verified student fills in name, handle, category, description, join policy and optionally a logo, cover and rules. The club is **pending** and only the founder sees it ("In review").
2. Staff approve or reject in Filament with a note. Approval makes the club live, creates its chat and tells the founder. Rejection tells the founder why, and they can edit and resubmit.
3. Staff can **suspend** a live club: it disappears from browse and its page reads "Unavailable".

Limits: one pending club per student, five founded clubs per student.

## Joining

| Policy | What a student sees | What happens |
| --- | --- | --- |
| Open | Join | Member at once, added to the club chat. |
| Request | Request to join (optional note, 280 characters) | Pending request. Moderators and above approve or decline. Declined students can ask again after 7 days. |

Leaving removes you from the club chat. Founders cannot leave; transferring a club is a staff action for now.

## Roles

`founder > president > admin > moderator > member`

| Action | Moderator | Admin, president | Founder |
| --- | --- | --- | --- |
| Approve or decline requests | ✓ | ✓ | ✓ |
| Remove a member ranked below you | ✓ | ✓ | ✓ |
| Remove posts in the club | ✓ | ✓ | ✓ |
| Edit club profile, rules, join policy | | ✓ | ✓ |
| Change roles (up to, not including, your own rank) | | ✓ | ✓ |

Staff can do all of the above.

## Club feed

- Members post into the club from the club page. A club post is either **Club** (members only) or **Campus** (also shows in the campus feed with "in {club}").
- Moderators and above can remove any post in the club.
- The campus feed and profiles show the club name on club posts.

## Club chat

- One chat per club, created on approval. Joining adds you, leaving removes you; you cannot leave the chat on its own, only mute it.
- It lives in the inbox with the club logo and name. Same message types as group chats.
- Typing is shared only in clubs under 50 members, to keep the socket light.

## Discovery

- Clubs tab: your clubs first, then browse by category with search.
- Categories: Academic, Tech, Arts, Music, Sports, Faith, Culture, Career, Volunteering, Gaming, Media, Hall, Other.
- Club page: cover, logo, name, handle, category, member count, friends who are members, description, rules, join button, then Feed and Members.

## API

| Method | Path | Notes |
| --- | --- | --- |
| GET | `/clubs` | Approved clubs on your campus. `category`, `q`, `mine=1`, cursor paging. |
| POST | `/clubs` | Create (pending). |
| GET | `/clubs/handles/{handle}` | Handle availability. |
| GET | `/clubs/{handle}` | Detail with the viewer's role or request state. |
| PATCH | `/clubs/{handle}` | Edit (admin and above). Edits by the founder while pending or rejected resubmit it. |
| GET | `/clubs/{handle}/posts` | Club feed. Members-only posts need membership. |
| PUT, DELETE | `/clubs/{handle}/membership` | Join or request, leave or cancel a request. |
| GET | `/clubs/{handle}/members` | Members, highest role first. |
| PATCH, DELETE | `/clubs/{handle}/members/{username}` | Change role, remove. |
| GET | `/clubs/{handle}/requests` | Pending requests (moderator and above). |
| POST | `/clubs/{handle}/requests/{id}/approve`, `/decline` | |

Posts take an optional `club_id`; `audience: club` requires it.

## Activity

- Founder: club approved, club rejected (with the note).
- Requester: request approved.
- Moderators and above: new join requests, grouped per club.

## Later

Announcements channel with push, events (Phase 4), invite-only clubs and invite links, founder transfer, club polls, "show less from this club", suggested clubs in onboarding.
