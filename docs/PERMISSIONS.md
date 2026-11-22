# Permission Matrix

Enforced in Laravel policies. Clients may hide controls but never decide access.

Roles: **Guest** (no account), **Student** (verified campus member), **Club Mod** (moderator), **Club Admin** (admin, president, founder), **Staff** (`is_staff`, Filament access).

| Action | Guest | Student | Club Mod | Club Admin | Staff |
| --- | --- | --- | --- | --- | --- |
| View public club / event page | ✓ | ✓ | ✓ | ✓ | ✓ |
| View campus feed | | own campus | own campus | own campus | all |
| Create post / comment / react | | ✓ | ✓ | ✓ | ✓ |
| Post anonymously | | ✓ (rate limited) | ✓ | ✓ | |
| Edit / delete own post | | ✓ | ✓ | ✓ | ✓ |
| Remove others' post | | | in own club | in own club | ✓ |
| Create club | | ✓ (enters review) | | | ✓ |
| Edit club profile, rules | | | | ✓ | ✓ |
| Approve join requests | | | ✓ | ✓ | ✓ |
| Change member roles | | | | ✓ (not founder) | ✓ |
| Post club announcement | | | ✓ | ✓ | |
| Create event | | | | ✓ (approved clubs) | ✓ |
| Check in tickets | | | ✓ (own events) | ✓ | ✓ |
| RSVP / buy ticket | | ✓ | ✓ | ✓ | ✓ |
| Message a user | | per recipient `allow_messages_from`; otherwise a request | | | |
| Read a conversation | | participants only | | | via reports only, audit-logged |
| Create a group chat | | ✓ (verified campus) | | | |
| Post in club announcements | | | ✓ | ✓ | |
| See a Moment | | per audience (campus, friends, close friends) | | | ✓ |
| See who is on your close friends | | owner only | | | |
| Report content / block user | | ✓ | ✓ | ✓ | ✓ |
| Resolve reports | | | own club content | own club content | ✓ |
| Reveal anonymous author | | | | | safety staff only, audit-logged |
| View orders | | own | | | commerce staff |
| Manage campuses, products, Daily Drops | | | | | ✓ |
| View own timetable, exams, deadlines | | own only | own only | own only | support only, audit-logged |
| Share timetable copy link | | ✓ | ✓ | ✓ | |
| See a friend's free/busy | | mutual consent | mutual consent | mutual consent | |
| Upload past questions, tips, resources | | ✓ (verified campus) | | | |
| Approve past papers for a course | | course reps and trusted reviewers | | | ✓ |
| See a student's programme and level | | owner; others only if they opt in | | | ✓ |
| Handle takedown requests | | | | | ✓ |
| Manage semesters, academic dates, venues, course catalogue | | suggest catalogue entries | | | ✓ |
| View bus map, bus timetables, alerts | ✓ (public) | ✓ | ✓ | ✓ | ✓ |
| Subscribe to stop arrival alerts | | ✓ | ✓ | ✓ | ✓ |
| Start shift / send positions | | | | | drivers only (`driver` role) |
| Manage routes, stops, vehicles, alerts | | | | | transit staff |
| View position history | | | | | transit staff, audit-logged |

Blocks apply in both directions: neither side sees the other's posts, profile or messages.
