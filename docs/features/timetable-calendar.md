# Timetable and Calendar

A student's week in one place: classes, exams, deadlines, the academic calendar, events they RSVP'd to and club meetups. It gives students a reason to open the app several times a day, and it connects to the bus: "Your 10:30 is at the College of Engineering. Leave now, the next shuttle is 4 min away."

## Goals

- Setting up a semester timetable takes under two minutes, or seconds if a coursemate shares theirs.
- Today's schedule is the first thing on Home.
- No class or exam is missed: reminders arrive at the right time, with the venue and how to get there.
- Private by default. A timetable reveals where someone will be, so nothing is shared without a choice.

## Features

### Personal timetable

- Add courses with code, title, a colour, and an optional lecturer.
- Add weekly sessions per course: day, start and end time, venue, kind (lecture, tutorial, lab, practical), and the weeks it runs.
- One-off changes: cancel or move a single session ("No class Thursday", "Moved to FF1") without editing the weekly pattern.
- Semester boundaries come from the academic calendar, so sessions stop on their own after the last teaching week and resume next semester.

### Fast setup

1. **Copy from a coursemate.** A shared timetable link or QR code imports every course and session in one tap. Most students in a class have the same timetable, so this spreads naturally.
2. **Course catalogue.** Typing a course code suggests the title and common session times already entered by others on the same campus. The catalogue is crowdsourced and staff can confirm entries.
3. **Official import (later).** If the university publishes timetables in a usable format, staff import them per programme and level, and students pick theirs.
4. **Screenshot import (later).** Photograph a printed timetable and confirm the parsed sessions.

### Academic calendar

Campus-wide dates managed by staff in Filament: semester start and end, registration, re-access, mid-semesters, revision week, exams, holidays, matriculation and congregation. Shown on every student's calendar, with countdowns for the big ones.

### Exams and deadlines

- Exam timetable entries per course: date, time, venue and seat number, with a countdown.
- Personal deadlines (assignments, quizzes, project submissions) linked to a course, with reminders.

### One agenda

**Today** and **Week** views combine classes, exams, deadlines, academic dates, RSVP'd events and club meetings, colour-coded by course or source. A "Now and next" card on Home shows the current or next item with a countdown.

### Reminders

- Class reminders a set time before (default 15 minutes), with venue.
- When the venue is near a bus stop, the reminder carries the next shuttle ETA once live tracking exists.
- Exam reminders the day before and an hour before.
- Quiet hours are respected, and reminders can be turned off per course.

### Widgets and system calendar

- "Next class" home-screen widget, alongside the bus widget.
- Subscribe from Google Calendar or Apple Calendar through a private ICS link that the student can reset.

### Friends (opt-in)

- **Free together:** with consent on both sides, show when friends are free at the same time to plan a meetup. Only free and busy blocks are shared, never course or venue.
- **Classmates:** see who else in your network takes the same course, if they choose to be visible.

### Venues

A campus venue directory (lecture halls, labs, auditoriums) with codes, map pins and nearest bus stop. Students pick venues instead of typing them, which keeps reminders and directions accurate.

## Data model

| Table | Key columns | Notes |
| --- | --- | --- |
| venues | id, campus_id, code, name, lat, lng, nearest_stop_id (nullable) | Links timetable to transit |
| courses | id, campus_id, code, title, confirmed_at | Shared catalogue, unique per campus and code |
| enrolments | id, user_id, course_id, color, lecturer, semester_id | A student's courses for a semester |
| class_sessions | id, enrolment_id, weekday, starts_at (time), ends_at (time), venue_id (nullable), venue_text, kind, weeks (jsonb, nullable = all teaching weeks) | Weekly pattern |
| session_exceptions | id, class_session_id, on_date, status (cancelled, moved), new_starts_at, new_ends_at, new_venue_id | One-off changes |
| semesters | id, campus_id, name, starts_on, ends_on, teaching_weeks | From the academic calendar |
| academic_dates | id, campus_id, semester_id, kind, title, starts_on, ends_on | Staff-managed |
| exams | id, enrolment_id, starts_at, venue_id, seat, notes | Per student |
| deadlines | id, user_id, enrolment_id (nullable), title, due_at, done_at | Personal to-dos |
| timetable_shares | id, user_id, semester_id, token, expires_at, uses | Copy links and QR codes |
| calendar_feeds | id, user_id, token, last_accessed_at | Private ICS subscription, resettable |
| free_busy_consents | user_id, friend_id, granted_at | Both directions required to show free time |

Recurrence is expanded on read for the requested range (today, a week) instead of stored as rows, so editing the weekly pattern never leaves stale copies.

## Privacy

- Timetables, exams and deadlines are visible only to their owner.
- A share link copies sessions into someone else's timetable. It never gives live access to yours.
- Free-together needs consent from both people and exposes only busy blocks.
- The ICS feed URL is secret, revocable, and contains no other user's data.

## Open questions

- Does KNUST publish lecture and exam timetables digitally (per college, programme and level), and could the Registry share them?
- Official venue names and codes for lecture halls, and whether a campus map dataset exists.
- KNUST academic calendar for the launch semester.
