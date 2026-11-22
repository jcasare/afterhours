# Anonymous posts and comments

Students can say things they would not put their name to, without the feed turning into a free-for-all.

## Posts

- "🎭 Anonymous" in the composer. The post shows as "Anonymous" with a mask, never links to a profile and never appears on the author's profile or in their post count, except to the author, who sees a "You" chip.
- Campus or Everyone only. Followers-only would narrow the author down to people they know.
- Three anonymous posts per person per day.
- Reactions and comments notify the author as usual.

## Comments

- The comment bar has a mask toggle. Your **first** comment on a post fixes how you appear there:
  - anonymous: you get an alias for that post ("Anonymous Fox", one animal per person per thread) and every later comment or reply you make there uses it, whatever the toggle says;
  - named: you stay named there.
- The anonymous author of a post is always "Author" (with an OP badge) in its thread.
- Aliases differ per post, so nobody can follow an anonymous person across threads.

## Notifications

Anything caused by anonymous content (comments, replies, mentions) shows the alias and no avatar, in the app and in push. Anonymous items never group with named ones.

## Safety

- `author_id` stays on every row, so blocks, deletes, rate limits, suspensions and moderation work exactly as for named content. Only the API layer hides it.
- Blocks still apply both ways: you never see anonymous content from someone you blocked, which reveals nothing.
- Anonymous authors cannot be blocked by name from the app; reporting reaches staff, who see the real author in Filament.

## Later

Audit log for staff reveals, a per-campus switch to turn anonymity off, stricter limits for new accounts.
