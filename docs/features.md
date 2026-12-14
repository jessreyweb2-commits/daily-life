# Approved Feature Scope

Status: **complete for approved scope (A01–E04)**. Groups **A — Daily Planning (A01–A07)**, **B — Time Tools (B01–B03)**, **C — Motivation (C01–C03)**, **D — Finance (D01–D04)**, and **E — Personal Well-being (E01–E04)** are implemented.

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
| D01 | Income Source Management | Implemented |
| D02 | Custom Income Details | Implemented |
| D03 | Automatic Income Projection | Implemented |
| D04 | Manual Expense Tracker | Implemented |

**D01 implemented scope:** authenticated regular users can create, list (all or active-only), edit, pause/activate, and delete personal income sources (`name`, `type`, `amount`, `currency`, `frequency`, optional `start_date`/`end_date`).

**D02 implemented scope:** authenticated regular users can attach and update custom income metadata per source (`payer_name`, `payment_method`, `pay_day`, `tax_rate`, `notes`, and up to 20 custom `{ label, value }` fields) via a dedicated `/api/v1/finance/income-sources/{incomeSource}/details` endpoint and UI editor.

**D03 implemented scope:** authenticated regular users receive server-computed automatic income projections (`GET /api/v1/finance/income-projection`) in their stored IANA timezone across a configurable 1–12 month horizon, including monthly/annual gross and net-after-tax run-rates, active source breakdowns, multi-currency totals, start/end date bounds, and scheduled one-time payouts.

**D04 implemented scope:** authenticated regular users can log, filter (by month, specific date, category, or recent all), edit, and delete manual expenses (`title`, `category`, `amount`, `currency`, `expense_date`, optional `payment_method` and `notes`) with server-computed totals per currency and category.

Finance records are strictly private: server-side ownership policies (`IncomeSourcePolicy`, `ExpensePolicy`) and `role:user` route middleware deny administrator read and write access as well as cross-user access.

## E — Personal Well-being

| ID | Feature | Status |
| --- | --- | --- |
| E01 | Daily Mood Tracker | Implemented |
| E02 | Mood Notes | Implemented |
| E03 | Adaptive Mood Questions | Implemented |
| E04 | Scheduled Check-ins | Implemented |

**E01 implemented scope:** authenticated regular users can log, filter (by date or mood), edit, and delete daily mood entries (`mood`: `great|good|okay|low|stressed`, derived 1–5 `mood_score`, optional `energy_level`, `stress_level`, `tags`, and `notes`) in their stored IANA timezone with server-computed average mood scores and counts.

**E02 implemented scope:** authenticated regular users can view, filter (`with_notes`), save, update, and clear mood notes via a dedicated `/api/v1/well-being/mood-entries/{moodEntry}/notes` endpoint and UI editor.

**E03 implemented scope:** authenticated regular users receive adaptive reflective prompts keyed by their latest or chosen mood and local time of day (`morning`, `afternoon`, `evening`), and can save, edit, and delete reflection answers.

**E04 implemented scope:** authenticated regular users can schedule recurring daily or weekday check-ins (`title`, `check_in_time`, `days_of_week`, optional `prompt_note`, `enabled`), toggle active state, and mark check-ins completed (`last_checked_in_at` / `checked_in_today`).

Mood, mood-note, reflection, and check-in data is strictly private: server-side ownership policies (`MoodEntryPolicy`, `MoodReflectionPolicy`, `WellBeingCheckInPolicy`) and `role:user` route middleware deny administrator read and write access as well as cross-user access.

## Explicitly Deferred

Ideas not listed above are not approved requirements. Do not implement them without an explicit scope update.
