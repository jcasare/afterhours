# Navigation Maps

## Mobile (Expo)

Bottom tabs: **Home · Discover · Create (+) · Clubs · Profile**. Messages and notifications sit in the Home header.

```
Onboarding
  Welcome → Sign up (email) → Verify campus email → Username + avatar → Interests → Suggested clubs → Home
Home
  Feed [For You | Following | My Campus] → Post detail → Comments
  Daily Drop card → Respond (public / anonymous) → Results
  Header: Notifications, Messages → Conversation
Discover
  Search, trending, clubs, people, events → Event detail → RSVP / Ticket checkout
Create
  Post (text, media, poll, question) → Audience → Publish
Clubs
  My clubs → Club space [Feed | Events | Members | Chat] → Club settings (admins)
  Browse categories → Club page → Join / Request
Profile
  Profile → Edit, Ticket wallet → Ticket QR, Bookmarks, Settings [Privacy, Notifications, Blocked, Account deletion]
```

Deep links: `/{brand-domain}/e/{eventId}`, `/c/{clubHandle}`, `/p/{postId}` open the matching screen when the app is installed, otherwise the web page.

## Web (Nuxt) MVP

Public, server-rendered with Open Graph previews:

```
/                 Landing + app store links
/c/:handle        Club page: about, upcoming events, join (sign in)
/e/:id            Event page: details, RSVP / buy ticket
/p/:id            Public post preview (only if audience = public)
/login, /signup
/organiser        Club admin tools: events, attendees, check-in, members
```

Desktop uses a left sidebar; mobile web uses a bottom bar with the same items as the app.

## Admin (Filament, /admin)

Campuses · Users · Clubs (review queue) · Reports queue · Daily Drops · Events · Products · Orders · Payments · Audit log
