# Ranking, Recommendations and Churn

Goal: every session is worth opening the app for, so students keep coming back. We optimise for **meaningful actions** (reply, RSVP, club join, Drop answer, follow, bus check), not raw time spent. Date: 2026-11-22.

## Why not a pure TikTok clone

- TikTok's model learns from billions of short-video watch signals. One campus at launch produces hundreds of posts a day. Social graph, campus and interest signals carry far more information at our scale.
- Time-spent maximisation drives compulsive use, which is the fastest way to get a campus app criticised by administrators and parents. Meaningful-action targets grow retention without that risk.
- The blueprint requires explainable recommendations and forbids using shopping activity for social personalisation.

## Architecture

```text
interaction_events ──► feature store (Redis + Postgres) ──► candidate generation ──► ranking ──► re-ranking ──► feed
        ▲                                                         │                     │             │
        └────────────────────────── impressions, dwell, actions ◄─┴─────────────────────┴─────────────┘
```

### 1. Signals (`interaction_events`)

| Signal | Weight direction | Notes |
| --- | --- | --- |
| impression, dwell_ms | weak + | Dwell only counts above a threshold, capped to avoid rewarding confusion |
| react, bookmark | + | |
| comment, reply, share | strong + | Shares to WhatsApp count most |
| profile visit, follow | strong + | |
| club join, RSVP, ticket | strongest + | |
| hide, "not interested", mute | strong − | Respected immediately |
| report, block | hard filter | Author and similar content suppressed for that user |
| skip (fast scroll past) | weak − | |

Events are batched from clients, stored in a day-partitioned table, aggregated hourly into features. Commerce events are excluded by design.

### 2. Candidate generation (a few hundred per request)

- Social: posts from follows, clubs joined, same hall, same programme and year.
- Campus: trending on my campus (velocity of meaningful actions, not raw views).
- Interest: posts in categories matching declared interests and learned affinities.
- Fresh: new posts with few impressions get a guaranteed exploration slot.
- Events and Drops: upcoming events friends are attending, today's Drop.

### 3. Ranking

**v1 (Phase 2, no ML needed):** a weighted score in SQL/PHP, tuned by experiment.

```text
score = Σ p̂(action) × value(action)  ×  freshness_decay(age)  ×  affinity(viewer, author)  ×  quality(author)
```

- `p̂(action)` starts as smoothed historical rates per post type and author, cohort-level until we have per-user data.
- `affinity` from interactions between viewer and author, club co-membership, hall and programme overlap.
- `freshness_decay` is a half-life of a few hours for the feed and longer for events.
- `quality` penalises authors with high report or hide rates.

**v2 (when we have ~50k daily events):** a gradient-boosted model (LightGBM) predicting the probability of each meaningful action from viewer, author, post and context features. Served from the API through a small Python service, retrained nightly.

**v3 (multi-campus scale):** a two-tower embedding model for candidate retrieval across campuses and interests.

### 4. Re-ranking (always on)

- Diversity: no more than two in a row from the same author or club, mix of post types.
- Safety: down-rank borderline content, hard-filter reported or blocked.
- Exploration: about 10% of slots for new authors, new clubs and new students, which also solves cold start.
- Fatigue: suppress repeats a user has already seen.
- Caught-up marker once high-quality candidates run out, instead of padding the feed with filler.

### 5. Explainability and control

- Every recommended item carries a reason: "Because you're in Coding Club", "3 friends are going", "Trending in Unity Hall".
- "Not interested" and "Show less from this club" work immediately.
- A Following tab ordered by time is always available.

## Cold start

- New student: interests and suggested clubs from onboarding, plus hall, programme and year. Show the best of campus this week, biased toward clubs with active members in their hall.
- New post: guaranteed exploration impressions to a small, relevant audience, then rank on early meaningful-action rate.
- New campus: seeded by ambassadors, clubs and Daily Drops before opening to all students.

## Churn prediction and win-back

| Piece | v1 | Later |
| --- | --- | --- |
| Risk score | Rules: days since last meaningful action, drop in weekly sessions vs own baseline, no clubs joined, no follows | Logistic regression or GBM on the same features, retrained weekly |
| Critical moments | First 7 days: get to 3 clubs, 5 follows, 1 Drop answer, 1 saved bus stop. These predict long-term retention in most social apps, and we verify that with our own data | Personalised onboarding paths by cohort |
| Win-back | One relevant nudge when risk rises: a friend's upcoming event, a reply waiting, their club's announcement, their bus route back in service | Channel choice (push, email, in-app) by past response |
| Limits | Max one win-back nudge per week, never fabricated urgency, stops after two ignored nudges | Same |

## Measurement

- North star: weekly students taking at least 3 meaningful actions.
- Guardrail metrics: report rate, hide rate, notification opt-out rate, uninstall rate, late-night session share.
- Every ranking change ships behind an A/B flag with a holdout group, judged on 7-day and 30-day retention, not same-day clicks.

## Data model additions

| Table | Notes |
| --- | --- |
| interaction_events | user_id, subject (morph), event, dwell_ms, surface, position, session_id, created_at. Day-partitioned, raw kept 90 days |
| user_affinities | viewer_id, target (morph: user, club, category), score, updated_at |
| content_features | post_id, hourly aggregates of impressions and meaningful actions |
| user_engagement_daily | per user per day: sessions, meaningful actions, churn risk |
| experiments, experiment_assignments | A/B flags and sticky assignment |
