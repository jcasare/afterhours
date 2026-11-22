# Navigation Maps

## Mobile (Expo)

Bottom tabs: **Home · Discover · Bus · Clubs · Profile**. Create is a floating action on Home and Clubs. Messages and notifications sit in the Home header. Bus gets a tab because it is the most frequent utility use and drives daily opens.

```text
Onboarding
  Welcome → Sign up (email) → Verify campus email → Username + avatar → Interests → Suggested clubs → Home
Home
  Now and next card (current or next class, countdown, venue, bus ETA) → Calendar
  Header: Calendar icon → Calendar [Today | Week] → Session detail (venue on map, change or cancel this week)
  Calendar → Add course → Sessions · Copy a coursemate's timetable (link or QR) · Exams · Deadlines · Calendar subscription
  Feed [For You | Following | My Campus] → Post detail → Comments
  Daily Drop card → Respond (public / anonymous) → Results
  Moments row at the top of the feed → Moment viewer (reply, react)
  Header: Notifications, Inbox [Chats | Requests] → Conversation (text, photo, voice note, reply, react, share) → Chat info (members, mute, report)
  New chat → pick friends → direct or group
Discover
  Search, trending, clubs, people, events → Event detail → RSVP / Ticket checkout
  Study: My courses (from programme and timetable) → Course page [Past questions | Tips | Discussion | Groups | Resources]
    Past question → Paper viewer (offline download) → Solutions thread
    Upload paper (photos or PDF, tag year and type) · Add a tip · Create or join a study group
Create (floating action)
  Post (text, media, poll, question) → Audience → Publish
Bus
  Nearest stop card: next arrivals per route, crowding → Stop detail → "Notify me" toggle
  Live map: routes, buses, stops → Bus detail (route, next stops, ETA)
  Routes → Route detail (stops, timetable, works offline)
  Alerts banner → Alert detail
Clubs
  My clubs → Club space [Feed | Events | Members | Chat] → Club settings (admins)
  Browse categories → Club page → Join / Request
Profile
  Profile → Edit (status, profile song, close friends), Followers / Following, Ticket wallet → Ticket QR, Bookmarks, Settings [Privacy, Notifications, Blocked, Account deletion]
```

Deep links: `/{brand-domain}/e/{eventId}`, `/c/{clubHandle}`, `/p/{postId}` open the matching screen when the app is installed, otherwise the web page.

## Web (Nuxt) MVP

Public, server-rendered with Open Graph previews:

```text
/                 Landing + app store links
/c/:handle        Club page: about, upcoming events, join (sign in)
/e/:id            Event page: details, RSVP / buy ticket
/p/:id            Public post preview (only if audience = public)
/login, /signup
/organiser        Club admin tools: events, attendees, check-in, members
```

Desktop uses a left sidebar; mobile web uses a bottom bar with the same items as the app.

## Driver app (Expo, Android)

```text
Sign in (driver account) → Pick vehicle + route → Start shift (foreground tracking notification)
  On shift: big status screen, occupancy buttons [Seats | Standing | Full], end shift
```

## Admin (Filament, /admin)

Campuses · Users · Academics [Colleges, Programmes, Curricula, Course catalogue, Semesters, Academic dates, Venues] · Study [Past papers review queue, Tips moderation, Course reps, Takedown requests] · Clubs (review queue) · Reports queue · Daily Drops · Events · Transit [Routes, Stops, Timetables, Vehicles, Drivers, Live board, Alerts] · Products · Orders · Payments · Audit log
