# Retention Playbook

What keeps students opening the app, borrowed from the apps they already love, adapted for KNUST and Ghana. Date: 2026-11-22.

## What the market shows

| App | What works | Takeaway for us |
| --- | --- | --- |
| Fizz (campus anonymous feed) | Reported 50%+ of a campus within two months of launch, strong retention, then marketplace, events and delivery on top | Campus density + utility layers. But it has had ongoing moderation problems, so anonymity must be designed carefully |
| Partiful | Invites are a social object: meme-able designs, who's going, comments. Guests RSVP from a link without the app. 60%+ of active users check weekly | Event pages that look great when shared on WhatsApp and work without an install |
| BeReal / Locket | A daily ritual and a home-screen presence (widgets) | Daily Drop as a ritual. Widgets for bus and Drop |
| Duolingo-style streaks | Streak freezes lengthen streaks noticeably (vendor data) | Gentle streaks with freezes, never guilt |
| Spotify Wrapped | A yearly shareable identity moment | Semester Wrapped |
| Citymapper / transit apps | Utility you need daily, live ETAs in the notification shade | Bus tab, live ETA notification, widgets |

Benchmarks to beat: social-app medians are about 40% day-1, 18% day-7, 12% day-30, and breakout apps often fall back toward the median within a year. Utility is what stops the fall.

## The loop

```text
Utility gets them in daily   →   Social gives them a reason to stay   →   Identity makes them share
(bus, timetable, events)          (Drop, clubs, friends going)              (Wrapped, invites, result cards)
```

## Features, by phase

### Phase 1: feel like a top app from day one

- **Value before signup.** Pick your campus, see the live campus feed and next bus, then sign up when you want to act.
- **Instant UI.** Optimistic reactions and comments, skeleton loaders (never spinners), cached feed on launch.
- **Haptics and motion.** Light haptic on press, success haptic on RSVP and ticket purchase, shared motion tokens, honours reduced motion. (Built in the design system.)
- **Low-data mode.** Ghana data is expensive. Images load on tap, video never autoplays on mobile data, compressed variants by default.

### Phase 2: daily ritual

- **Messaging.** DMs, group chats, voice notes and shares keep conversations that start on the feed inside the app. See [messaging-and-social.md](../features/messaging-and-social.md).
- **Moments and status.** 24-hour stories and a one-line status give low-pressure reasons to post and check in daily.
- **Friends.** Mutual follows, close friends and "people you may know" with the reason shown.
- **Daily Drop, time-boxed.** One campus prompt a day with a short live window. Answer to unlock everyone else's answers. Result cards share to WhatsApp Status and Instagram Stories.
- **Gentle streaks.** Drop streak with automatic freezes, no "you'll lose it" pressure, paused during exams.
- **Positive anonymous polls.** "Who in your hall gives the best advice?", with compliment-only options. Safer than open confessions, still anonymous fun. Rate limited, moderated.
- **People you actually know.** Suggestions from same hall, programme, year and clubs.
- **Smart notifications.** Capped per day, ranked by relevance (friend going, reply, bus near), quiet hours by default.

### Phase 3: utility hooks

- **Timetable and calendar.** "Now and next" on Home, class reminders with venue, copy a coursemate's timetable by link or QR, exam countdowns. See [timetable-calendar.md](../features/timetable-calendar.md).
- **Study Hub.** Past questions, course tips and study groups on one page per course. Likely the strongest reason to install, and the busiest feature in exam season. See [study-hub.md](../features/study-hub.md).
- **Leave-now reminders.** Class reminder plus next shuttle ETA when the venue is near a stop.
- **Bus widget** on the Android home screen: next bus at your saved stop.
- **Live bus notification.** Android 16 progress-style Live Update and iOS Live Activity: "Unity Hall loop · 3 min".
- **Shareable everything.** Club, event and Drop links render rich previews on WhatsApp and open the app or the web page.

### Phase 4: events people talk about

- **Partiful-style event pages.** Bold poster, who's going (friends first), comments, RSVP from the web link without the app, waitlist when full, host announcements to attendees.
- **MoMo checkout** for tickets, with the ticket in the wallet and a success moment.

### Later

- **Semester Wrapped.** Clubs joined, events attended, bus rides taken, top Drops answered. Shareable cards at semester end.
- **Campus utilities.** Opt-in "free together" with friends, hall announcements, lost and found, student marketplace.

## Design patterns we adopt

| Pattern | Where |
| --- | --- |
| Bottom sheets over modals | Create, filters, RSVP |
| Shared-element transitions | Event card → event detail, club card → club |
| Double-tap to react, reaction burst | Feed |
| Pull-to-refresh with a branded animation | Feed, Bus |
| Big numbers, tabular figures | ETAs, countdowns, counts |
| "You're all caught up" marker | Feed, so it never feels endless |
| Personal empty states | "Join 3 clubs to fill your feed" with one-tap suggestions |

## Guardrails

Retention through value, not compulsion. These are product rules, not suggestions.

- No infinite autoplay feed by default. A caught-up marker ends the session gracefully.
- Streaks never punish. Freezes are automatic, and exam periods pause them.
- Notification cap per day, quiet hours on by default.
- Anonymous features are compliment-only or moderated, rate limited, and audited (see ARCHITECTURE privacy section).
- Success metrics are meaningful actions (RSVPs, club joins, Drop answers, bus checks), not raw time spent.

## Sources

- Fizz: https://techcrunch.com/2025/02/06/fizz-brings-on-tiktok-alum-to-help-build-out-its-marketplace-and-recommendation-engine/, https://www.techbuzz.ai/articles/fizz-pivots-social-app-adds-15-min-grocery-delivery, https://govtech.com/education/higher-ed/universities-weigh-pros-and-cons-of-student-made-fizz-app
- Partiful: https://www.nbcnewyork.com/news/business/money-report/meet-partiful-the-gen-z-party-planning-staple-thats-taking-on-apple/6231135/?amp=1, https://ca.style.yahoo.com/party-ill-seriously-want-partiful-090058088.html
- Widgets, streaks, benchmarks: https://neoads.substack.com/p/the-widget-effect, https://trophy.so/blog/mobile-app-engagement-strategies, https://uxcam.com/blog/mobile-app-retention-benchmarks/, https://techcrunch.com/2022/06/16/the-next-big-social-platform-isthe-smartphones-homescreen
- Locket: https://www.prnewswire.com/news-releases/locket-solidifies-itself-as-go-to-social-platform-for-teens-and-young-adults-302826786.html
- Android 16 progress-centric notifications: https://developer.android.com/about/versions/16/features/progress-centric-notifications
