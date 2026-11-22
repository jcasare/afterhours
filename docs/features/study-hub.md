# Study Hub: Programmes, Courses, Past Questions and Tips

Every student asks the same questions each semester: "Who has past questions for this course?", "How do I pass it?", "Who else is taking it?". Today the answers live in scattered WhatsApp groups and photocopy shops. The Study Hub puts them on one page per course, connected to the student's programme, timetable and friends.

Past questions are likely the strongest single reason a new student installs the app, so they are treated as a launch feature.

## Structure

```text
Campus → College → Department → Programme (e.g. BSc Computer Science)
                                   └─ Level and semester → Courses (code, title, credit hours)
```

- Students optionally pick their **programme, level and year of entry** during onboarding or in their profile. It personalises course suggestions, timetable setup, coursemates and the feed.
- The **course catalogue** is shared with the timetable ([timetable-calendar.md](timetable-calendar.md)): one `courses` table per campus, keyed by course code.
- Programme structures are entered by staff, imported from official curricula where available, and corrected by course reps.

## Course page

One page per course code, the hub for everything about it:

| Section | What it holds |
| --- | --- |
| Overview | Title, credit hours, programmes and levels that take it, upcoming exam date (from the timetable) |
| Past questions | Papers by year, semester and type, with discussion per paper |
| Tips | How to pass, what to focus on, difficulty and workload ratings |
| Discussion | Questions and answers about the course ("Anyone solved Q3 from 2022?") |
| Study groups | Small groups with chat and scheduled sessions |
| Resources | Students' own notes, useful links, recommended videos |
| Coursemates | Friends and people in your network taking it, opt-in |

## Past questions bank

- **Upload** a paper as a PDF or photos. Photos are cropped and combined into one document on the phone. Each paper is tagged with course, academic year, semester and type (quiz, mid-semester, end of semester, resit).
- **Review before publishing.** Papers enter a Filament review queue. Course reps and trusted contributors can approve for their own courses once staff appoint them.
- **Duplicates** are flagged by course, year and type, with a near-duplicate check on page images.
- **Discussion per paper:** threaded solutions and explanations, with helpful votes. Answers marked "verified" by a course rep or a top contributor rise to the top.
- **Offline download** for revision without data, with a storage indicator.
- **Integrity rules:**
  - Only papers from exams that have already happened. Report "leaked or unreleased", which hides the paper at once pending review.
  - Takedown requests from the university or a lecturer are honoured within 24 hours through a documented process.
  - Uploader attribution is kept internally, never shown publicly unless the uploader chooses.
  - Exact policy to be confirmed with KNUST and the SRC before launch.

## Tips and reviews

- Structured: **difficulty** (1 to 5), **workload** (hours per week), **"how I passed"** free text, and optional tags (heavy on calculations, lots of reading, group project, attendance matters).
- **About the course, never the lecturer.** No lecturer ratings or names in tips. Reviews of people bring defamation risk and conflict with the university, and the useful information is about the course anyway. Moderation removes personal attacks.
- Posted with your handle or anonymously to the course page. Anonymous tips are audit-logged like anonymous posts.
- **Helpful votes** sort tips. Tips older than three academic years are marked as possibly outdated.
- Aggregate shown at the top: average difficulty, workload and the top three tips.

## Study groups

- Create or join a group for a course, with a size limit (default 8) and visibility (open, request to join, invite only).
- Each group gets a chat (messaging, [messaging-and-social.md](messaging-and-social.md)) and scheduled sessions that appear in members' calendars, with a venue and reminders.
- "Find a study buddy": a lightweight list of people in the course who opted in, filtered by level and preferred times.

## Mentors (later)

Students in higher levels can volunteer as mentors for their programme. Newer students see "Ask a Level 400" on course and programme pages, and requests arrive as message requests.

## Contributor recognition

Badges for helpful contributions per course ("Top contributor · CSM 281"), shown on profiles. No public leaderboards across the whole campus.

## Exam season

- Exam countdowns from the timetable, linked to the course page.
- Revision checklist per course from the student's own notes and the top tips.
- Past-question discussion surfaces at the top of the feed during exam weeks.
- Notification caps tighten and streaks pause, as set in the retention playbook.

## Data model

| Table | Key columns | Notes |
| --- | --- | --- |
| colleges | id, campus_id, name, short_name | |
| departments | id, college_id, name | |
| programmes | id, department_id, name, award (BSc, BA, HND), duration_years | |
| programme_courses | programme_id, course_id, level, semester, is_elective | Curriculum |
| student_programmes | user_id, programme_id, level, entry_year | Optional, private by default |
| courses | id, campus_id, code, title, credit_hours, confirmed_at | Shared with the timetable |
| past_papers | id, course_id, academic_year, semester, kind, file_media_id, page_count, status (pending, published, rejected, taken_down), uploader_id, reviewed_by, reviewed_at | One file per paper |
| paper_discussions | Comments on papers, reusing the comments table polymorphically | Solutions and explanations |
| course_tips | id, course_id, author_id, is_anonymous, difficulty, workload_hours, body, tags (jsonb), helpful_count, status | |
| tip_votes | tip_id, user_id | One per user |
| study_groups | id, course_id, conversation_id, name, capacity, visibility, owner_id | |
| study_group_members | study_group_id, user_id, role | |
| study_sessions | id, study_group_id, starts_at, ends_at, venue_id, venue_text | Appear in members' calendars |
| course_resources | id, course_id, author_id, kind (note, link, video), title, url, file_media_id, status | Own notes and links only |
| course_roles | course_id, user_id, role (rep, trusted) | Can approve papers for that course |
| takedown_requests | id, subject (morph), requester, reason, status, handled_at | Documented process |

## Phasing

| When | What |
| --- | --- |
| Phase 3 release (with the timetable) | Programmes and course catalogue, optional programme step in onboarding, course pages, past questions with review queue and discussion, tips with helpful votes, offline downloads |
| Phase 3 follow-up | Study groups and sessions (needs messaging from Phase 2), course resources, course reps |
| Later | Mentors, contributor badges, revision checklists, screenshot import of curricula |

## Open questions

- KNUST and SRC position on sharing past questions. Does the library or a department already publish them, and could we partner?
- Official programme structures and course codes per college.
- Who can serve as course reps and trusted reviewers at launch.
- Copyright: lecturer slides and handouts are excluded unless the lecturer allows it.
