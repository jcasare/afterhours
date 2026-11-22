AFTERHOURS
Your campus. Your people. Your space.
PRODUCT BLUEPRINT • WEB + MOBILE • DESIGN RESEARCH
Ghana-first campus social, communities, events and lifestyle platform

1. Product vision
AFTERHOURS is a Gen Z-focused campus social and lifestyle platform for university students and young adults in Ghana. It should become a digital home for campus life: students connect, share opinions, discover clubs, join communities, find events, message each other and access useful lifestyle services.
The product is social-first. The store and other commercial features support the wider platform; they should not make the app feel like an online shop with a social feed attached.
Launch strategy
Start with one university and build strong local density before expanding.
Design the data model for multiple universities from day one.
Make campus membership and campus-specific discovery clear.
Prioritise Android performance while supporting iOS and responsive web.
Use campus ambassadors, clubs, event organisers and student creators to seed activity.
2. Platform strategy: web and mobile together
AFTERHOURS needs both. The mobile apps should be the primary daily-use experience, while the web app must be a useful standalone product for discovery, sharing, onboarding, events and shopping. The admin and organiser tools should also be web-based.
Surface
Recommended technology
Primary purpose
Android + iOS student app
React Native + Expo + TypeScript
Daily feed, posting, clubs, messaging, push notifications, event tickets and shopping.
Responsive student web app
Nuxt 3 + Vue 3 + TypeScript
Public/shareable club and event pages, account access, feed browsing, club membership, event registration and shop.
Admin / organiser dashboard
Nuxt 3 + Vue 3; optionally Laravel Filament for internal admin
Moderation, user support, campus setup, club tools, event management, inventory, orders and analytics.
Backend API
Laravel + PostgreSQL + Redis
Shared authentication, business rules, data, payments, permissions, jobs and notifications.
Web should not be an afterthought
Public event pages with shareable links and social previews.
Public club pages with description, activity, upcoming events and join/sign-in actions.
Responsive student web experience for users who prefer a browser or arrive through a shared link.
Web checkout and order tracking for the lifestyle shop.
Desktop-friendly tools for club executives, event organisers and platform administrators.
Deep links should open the relevant screen in the mobile app when installed, with a sensible web fallback.
Shared architecture rule
Build one Laravel API and one source of truth. Mobile, student web and admin web must share the same backend rules, permissions, database and payment verification. Do not build separate business logic for each client.
3. Core product modules
A. Home / social feed
Campus-aware feed with text, image, short video, polls, questions and student updates.
Reactions, comments, replies, bookmarks, follows, sharing and reporting.
Feed tabs or filters such as For You, Following and My Campus.
Shareable posts and deep links; controls for audience and visibility.
B. Clubs & communities
Discover, create, join and manage student clubs and interest communities.
Categories: technology, entrepreneurship, music, entertainment, fashion, gaming, sports, fitness, photography, career development, volunteering and academic interests.
Club profile: name, handle, description, category, campus, logo, cover, rules and visibility.
Club spaces: feed, discussions, announcements, polls, member list, events and group chat.
Membership states: open join, request to join, invite-only; roles: founder, president, admin, moderator and member.
Support inter-university chapters and collaborations as the platform expands.
C. Anonymous participation
Anonymous posts or confessions with clear rules and reporting.
Protect public identity; limit internal access to audit data to authorised safety staff.
Moderation queue, rate limits, block/report tools and escalation process.
Prohibit doxxing, threats, targeted harassment, impersonation and non-consensual content.
D. Daily Drop
A scheduled campus question or prompt that encourages lightweight daily participation.
Campus-specific prompts, polls, public or anonymous responses, result cards and sharing.
Sponsored prompts may be introduced later and must be clearly labelled.
E. Discover
Explore trending conversations, clubs, people, campus activities and events.
Interest and campus filters; clear explanation of why recommendations appear.
Do not use sensitive shopping activity to personalise public social recommendations.
F. Events & tickets
Approved clubs and organisers can create events with poster, description, venue, date, time and capacity.
Free RSVP and paid ticketing, subject to payment-provider onboarding.
Ticket wallet, QR check-in, reminders, event sharing and organiser dashboard.
Support workshops, concerts, hall activities, sports, career fairs and club meetups.
G. Lifestyle shop
General personal-care, skincare, grooming, hygiene and everyday lifestyle essentials.
Catalogue, categories, search, product details, cart, checkout, payment status, order history and fulfilment tracking.
Support discreet, privacy-conscious order notifications and campus pickup where operationally available.
Keep personal purchases out of public profiles, feeds and social activity.
H. Profiles, messaging & notifications
Profiles with username, display name, avatar, campus, optional interests, clubs and public posts.
Privacy controls for discoverability, profile visibility and messaging.
One-to-one messaging, message requests, club group conversations and post/event sharing.
Push notifications for replies, club announcements, events and relevant account activity.
4. Monetisation model
Revenue stream
How it works
When to introduce
Lifestyle commerce
Product margin, bundles and fulfilment fees.
After trust and repeat usage begin to form.
Event ticketing
Commission on paid tickets and optional organiser tools.
Early, once event operations and payment reconciliation are reliable.
Sponsored placements
Clearly labelled campus campaigns, promoted events and sponsored prompts.
After meaningful campus reach exists.
Campus business profiles
Featured listings, offers and campaign packages for relevant local businesses.
After discovery usage is established.
Club promotion tools
Optional paid promotion for recruitment drives and events; core club tools remain free.
After club activity is consistent.
Premium features
Optional non-essential profile customisation or advanced tools.
Later; do not put essential community access behind a paywall.
5. Recommended technology stack
Layer
Recommendation
Notes
Mobile
React Native + Expo + TypeScript
One Android/iOS codebase, push, camera, deep links and app-store deployment.
Student web
Nuxt 3 + Vue 3 + TypeScript
SSR/SEO for public club and event pages; responsive authenticated web app.
Admin web
Nuxt 3 + Vue 3 or Laravel Filament
Use Nuxt for shared design language; Filament can accelerate internal CRUD/admin workflows.
Backend
Laravel modular monolith
Start as a well-separated modular monolith, not microservices.
Database
PostgreSQL
Relational integrity, transactions, indexing and full-text search.
Cache / queues
Redis + Laravel queues; Horizon
Notifications, scheduled prompts, media jobs and background work.
Realtime
Laravel Reverb / WebSockets
Add for chat and live updates when the use cases are ready.
Media
S3-compatible object storage + CDN
Secure uploads, image processing, size/type validation and delivery.
Payments
Paystack or Hubtel, after current merchant/product checks
Use verified webhooks and server-side payment confirmation.
Push
Firebase Cloud Messaging
Push delivery for Android and supported iOS/web workflows.
Testing / delivery
Pest or PHPUnit, Vitest, Playwright, GitHub Actions, Docker
Automated backend, UI and end-to-end coverage.
Stack recommendation: React Native + Expo for student mobile; Nuxt + Vue for web and dashboards; Laravel + PostgreSQL + Redis for the shared backend. This keeps the mobile experience native-feeling while retaining the team’s Vue strengths on web.
6. Architecture and engineering guidance
Organise Laravel into domains: Identity, Campus, Social, Clubs, Messaging, Events, Commerce, Payments, Notifications and Moderation.
Use API versioning and secure first-party authentication. Apply server-side authorisation to every protected operation.
Represent universities and campus membership explicitly; enforce campus scoping on the server.
Use database transactions for ticket and order flows; trust payment webhooks, not client redirects.
Separate sensitive order information from social profile and engagement data; apply least-privilege access and retention limits.
Use signed media uploads, content validation, moderation workflows and rate limits.
Optimise for common Android devices and variable mobile networks: compressed media, pagination, lazy loading and resilient empty/error states.
Add audit logs for moderation, payment, account and administrative actions.
7. Design direction and design research
Do not use AI-generated mockups as the primary design references. Build a reference board from real designers’ published case studies and screenshots of shipped products. The links below are online sources to inspect; they are not templates to copy. Review the original work, note the designer/creator and capture only the specific patterns relevant to AFTERHOURS.
Coluni: Personalized Campus Discovery App — Zeynep Saygısever (Behance). Campus discovery, interest-based recommendations and low-pressure ways to join communities. Open original reference
Meetclub App UX/UI Case Study — Zulfiyya Shikhaliyeva (Behance). Social discovery, activity planning and helping people find others to attend activities with. Open original reference
Campus Event Finder App — Arifa Parvin (Behance). Event discovery, event details and student-facing registration journeys. Open original reference
Unik — All-in-One Student App (Behance). Student app information architecture and combining multiple campus needs in one experience. Open original reference
Culture & History Club App (Behance). Club information, activities, events and university-oriented web experience. Open original reference
Social Community Mobile UI — SHIMUL BILLAH (Dribbble). Community discovery cards, category filters, join states and profile layouts. Open original reference
Outer — Social Event and Community Mobile App (Dribbble). Combines events, shared interests, profiles and messaging in one user journey. Open original reference
Mobbin — shipped mobile and web product screens. Use for real-world interaction patterns, screen sequences, onboarding, checkout, settings and responsive web examples. Open original reference
Dribbble Community App collection. Broader visual exploration for community cards, discovery and social UI patterns. Open original reference
How to use the references
Collect 3–5 references per feature instead of copying one product wholesale.
Capture screenshots from the original project pages into a Figma moodboard, with creator name and source URL.
Separate visual inspiration from UX evidence: a Dribbble concept may be visually useful but is not proof that a flow is usable.
Create an AFTERHOURS-specific design system and original layouts. Do not copy another designer’s branding or screen compositions.
Test prototypes with students at the launch university, including users on lower-cost Android phones and slower connections.
Suggested visual system to explore (not final branding)
Element
Starting direction
Mood
Social, expressive, confident, youthful, welcoming; avoid looking like a generic school portal.
Colour exploration
Test deep plum/ink, violet, lavender and warm neutral surfaces; validate contrast and readability.
Typography
Inter, Manrope or Plus Jakarta Sans; strong short headlines and highly legible body copy.
Components
Rounded cards, clear buttons, restrained gradients, consistent icon strokes and accessible tap targets.
Photography
Authentic Ghanaian campus moments and diverse student representation; obtain appropriate usage rights.
Responsive behaviour
Bottom navigation on mobile; clear sidebar/top navigation patterns on desktop; maintain consistent information architecture.
8. Safety, privacy and trust
Campus verification should be proportionate and should not expose student IDs publicly.
Provide reporting, blocking, moderation queues, appeals and clear community rules.
Design anonymous participation with anti-abuse controls and carefully restricted audit access.
Keep private purchases private; neutral notification wording and minimal data collection.
Provide clear consent and privacy settings, account deletion processes and secure access controls.
Review Ghanaian data protection, consumer, payment and product-specific obligations with qualified local advisers before launch.
9. Development roadmap
Phase 0 — Discovery
Confirm launch university, user journeys, moderation policy, privacy model, data model, technical architecture and design system.
Phase 1 — Foundation
Authentication, campus selection/verification, profiles, navigation, social feed, posts, reactions and comments.
Phase 2 — Engagement
Clubs, club roles, Daily Drop, polls, discovery, notifications, reporting and moderation.
Phase 3 — Mobile + web release
Deliver Android/iOS student app and responsive student web journeys against the same API; public club and event pages.
Phase 4 — Events
Event publishing, RSVP, ticketing, QR tickets, check-in and organiser tools.
Phase 5 — Lifestyle commerce
Catalogue, cart, checkout, payment gateway, orders, fulfilment and campus pickup.
Phase 6 — Growth
Sponsored placements, business profiles, club promotion, analytics and additional university rollout.
10. Success metrics
Activation: new signups completing onboarding and performing a meaningful action.
Retention: day-1, day-7 and day-30 returning users.
Community: active clubs, club posts, member participation and repeat event attendance.
Content health: meaningful interactions, report rates and moderation response times.
Events: event-page-to-RSVP conversion, ticket conversion and check-in rate.
Commerce: product-to-checkout conversion, successful payment rate, fulfilment reliability and repeat orders.
Platform: crash-free sessions, load time, API error rate and performance on mid-range Android devices.
11. Instructions for Claude / development agent
Inspect the repository before making changes; identify existing frameworks, conventions, deployment and working functionality.
Before coding, produce architecture, ERD, database schema, API map, permission matrix, navigation map, user journeys and prioritised backlog.
Implement one vertical slice at a time: migration, backend logic, authorisation, API, UI, validation and tests.
Build functional screens, not static mockups. Every visible control must work or be clearly marked as not yet implemented.
Include loading, empty, success and error states; use reusable components and shared design tokens.
Write migrations, seeders, factories and automated tests. Provide setup instructions and environment examples without real secrets.
Explain files changed, database changes, endpoints, test steps, known gaps and next steps after each phase.
Do not invent product claims, payment capabilities or regulatory certainty; flag assumptions requiring verification.
12. Initial deliverables
System architecture and module boundaries.
Entity relationship diagram and database schema.
API endpoint specification and permission matrix.
Mobile, student web and admin navigation maps.
Figma moodboard containing credited online references.
Design system and responsive screen prototypes.
Prioritised MVP backlog with acceptance criteria.
Deployment, monitoring, backup, privacy and security plan.
Product north star
Build a platform students open because it makes campus life more connected: they find their people through clubs, join conversations, discover events and participate in their university community. Mobile drives daily engagement; web makes discovery, sharing, access and management more open. Commerce should add value without compromising trust or privacy.

13. Online visual previews from original creators
These are direct visual-preview links surfaced from the original online design work or product showcase pages. Open the preview to inspect the actual interface imagery, then follow the project link in the design-reference section for context and creator attribution. These are not AFTERHOURS mockups and should be treated as research material, not assets to reuse without permission.
Campus social app concept — Dribbble visual preview. Open image preview — Study campus feed hierarchy, shortcut tiles, student profiles and campus-specific content.
Student networking app — Goin showcase visual preview. Open image preview — Study student groups, chats, interest discovery and upcoming events.
Campus events app — Ambi visual preview. Open image preview — Study event calendars, event discovery lists and event detail structure.
Campus Sync event platform — Behance visual preview. Open image preview — Study event-focused home screen, campus calendar and editorial event cards.
Social activity discovery — Dribbble visual preview. Open image preview — Study interest-based activity creation, community discovery and social onboarding.
Note: The previews are hosted by their respective publishers/CDNs. If a preview URL changes, use the project title and creator in the preceding reference list to locate the original publication.

AMENDMENTS

2026-11-22 · Campus transit
Add campus bus scheduling and live tracking as a core module. GTFS-aligned routes, stops, timetables and alerts ship with the Phase 3 release. Live tracking via a separate driver app follows in Phase 3b. Students are never tracked. Details: docs/research/design-systems-and-transit.md and docs/BACKLOG.md.

2026-11-22 · Design system
Shared DTCG design tokens feed Nuxt UI (web), React Native Reusables on Uniwind (mobile) and Filament (admin). Figma MCP with Code Connect once designs exist.

2026-11-22 · Retention and ranking
Retention through value: utility (bus, timetable, events) brings students in daily, social (Daily Drop, clubs, friends going) keeps them, identity moments (Semester Wrapped, shareable cards) spread the app. Feed ranking optimises meaningful actions, not time spent, with explainable recommendations and churn win-back nudges. Details: docs/research/retention-playbook.md and docs/research/recommendation-engine.md.

2026-11-23 · Timetable and calendar
Add a student timetable and calendar as a core utility module shipping with the Phase 3 release: personal weekly timetable with one-off changes, copy a coursemate's timetable by link or QR, campus academic calendar, exams and deadlines, a combined Today and Week agenda, class and exam reminders, a private ICS subscription, and a next-class widget with leave-now bus ETAs once live tracking exists. Private by default. Details: docs/features/timetable-calendar.md.

2026-11-23 · Messaging, friends and Gen Z features
Add in-app messaging in Phase 2 (DMs, group and club chats, message requests, photos, voice notes, shares, reactions, offline sending) on Laravel Reverb, which moves up from the bus phase. Extend the social graph with followers lists, friends as mutual follows, private accounts, close friends and people you may know. Add Moments (24-hour stories), status, friend sparks without loss alerts, and later profile songs. No live location or friends map, and no anonymous DMs. Messages are not end-to-end encrypted in the MVP. Details: docs/features/messaging-and-social.md.

2026-11-23 · Study Hub
Add a Study Hub with the Phase 3 release: programmes and curricula, an optional "what do you study?" step, one page per course with past questions (reviewed, discussable, downloadable offline), structured course tips (never about lecturers), discussion and coursemates. Study groups with chat and scheduled sessions follow once messaging exists. Past questions honour takedowns and the university's policy, to be confirmed with KNUST and the SRC. Details: docs/features/study-hub.md.
