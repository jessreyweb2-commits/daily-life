# Approved Feature Scope

Status: **in progress**. Groups **A — Daily Planning (A01–A07)**, **B — Time Tools (B01–B03)**, and **C — Motivation (C01–C03)** are implemented; Finance (D) and Personal Well-being (E) remain planned.

## A — Daily Planning

| ID | Feature | Status |
| --- | --- | --- |
| A01 | Onboarding | Implemented |
| A02 | Automatic Daily Planner | Implemented |
| A03 | Personalized Schedule | Implemented |
| A04 | Priority Task Manager | Implemented |
| A05 | Task Notes | Implemented |
| A06 | Deadline Tracker | Implemented |
| A07 | Daily Time Tracker | Implemented |

**A01 implemented scope:** regular users complete a one-time setup after registration or first login. The flow confirms their display name, stores a validated IANA timezone, and records `onboarding_completed_at`. Incomplete users are redirected to onboarding; administrators bypass the personal setup. The completion endpoint is idempotent and does not accept role or owner changes.

**A02 implemented scope:** an authenticated regular user opens a read-only plan for their current date in their stored timezone. If no plan exists for that local date, the backend generates one from a deterministic template of routine, focus, break, meal and review blocks, snapshots the timezone, and returns the timeline. There is at most one plan per user per local date, so repeat requests return the same plan without duplicating blocks. Administrators cannot generate personal plans.

**A03 implemented scope:** authenticated regular users can add, edit, and delete schedule blocks on today's daily plan. Changes run inside a transaction, automatically reorder blocks by `start_time`, and record `personalized_at` on the daily plan.

**A04 implemented scope:** authenticated regular users can create, list by local date, filter by priority (`high`, `medium`, `low`), update, complete/reopen, and delete personal tasks. Tasks are ordered with incomplete items first, then by priority and due date.

**A05 implemented scope:** authenticated regular users can save, update, and clear notes on any task they own via a dedicated notes endpoint and inline editor.

**A06 implemented scope:** authenticated regular users can attach optional `due_at` deadlines to tasks and view open deadlines ordered by `due_at` with timezone-aware `deadline_status` (`overdue`, `due_today`, `upcoming`, `completed`, `none`), reschedule deadlines, or mark them complete.

**A07 implemented scope:** authenticated regular users can log, list by date, update, and delete daily time entries (`minutes` between 1 and 1440) with server-computed daily totals (`meta.total_minutes`). Administrators are blocked from all personal planner mutations and endpoints.

## B — Time Tools

| ID | Feature | Status |
| --- | --- | --- |
| B01 | Alarm Clock | Implemented |
| B02 | Pomodoro Timer | Implemented |
| B03 | Scheduler | Implemented |

**B01 implemented scope:** authenticated regular users can create, list, toggle (`enabled`), edit, and delete personal alarms with `alarm_time` (`H:i`) and optional weekday recurrence (`days_of_week`). The SPA displays a live clock in the user's stored IANA timezone and triggers an in-browser chime/alert banner when an active alarm matches.

**B02 implemented scope:** authenticated regular users can start focus, short-break, or long-break Pomodoro sessions with configurable `focus_minutes` and `break_minutes`, pause, resume, complete, cancel, and delete sessions. The server computes authoritative remaining seconds and daily completed focus counts/minutes.

**B03 implemented scope:** authenticated regular users can schedule, list (upcoming or filtered by date/range), edit, mark complete/cancelled, and delete personal events (`scheduled_date`, `start_time`, `end_time`, optional `notes`). Administrators are blocked from all personal Time Tools endpoints.

## C — Motivation

| ID | Feature | Status |
| --- | --- | --- |
| C01 | Daily Affirmations | Implemented |
| C02 | Dynamic Affirmations | Implemented |
| C03 | Daily Quotes | Implemented |

**C01 implemented scope:** authenticated regular users receive one deterministic daily affirmation per local date in their stored IANA timezone (`GET /api/v1/motivation/affirmations/today`), can mark it acknowledged or favorite (`PATCH`), and view their recent/favorite archive.

**C02 implemented scope:** authenticated regular users can generate context- and time-of-day-adaptive affirmations (`morning`, `afternoon`, `evening` × `focus`, `calm`, `energy`, `confidence`, `reset`) with an optional personal anchor, or author, edit, favorite, and delete custom affirmations.

**C03 implemented scope:** authenticated regular users receive one deterministic daily quote with author and category per local date (`GET /api/v1/motivation/quotes/today`), can save/unsave favorites, and view their quote archive. Administrators are blocked from all personal Motivation endpoints.

## D — Finance

| ID | Feature | Status |
| --- | --- | --- |
| D01 | Income Source Management | Planned |
| D02 | Custom Income Details | Planned |
| D03 | Automatic Income Projection | Planned |
| D04 | Manual Expense Tracker | Planned |

Finance records are private. Server-side authorization must protect them; administrators may read aggregated reporting data only where explicitly approved, never manage personal records.

## E — Personal Well-being

| ID | Feature | Status |
| --- | --- | --- |
| E01 | Daily Mood Tracker | Planned |
| E02 | Mood Notes | Planned |
| E03 | Adaptive Mood Questions | Planned |
| E04 | Scheduled Check-ins | Planned |

Mood and mood-note data is private. Server-side authorization must prevent unrestricted administrator access.

## Explicitly Deferred

Ideas not listed above are not approved requirements. Do not implement them without an explicit scope update.
