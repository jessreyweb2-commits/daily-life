# API Conventions

## Base

- Base URL: `http://localhost:8000/api/v1`
- Frontend application: `http://localhost:5173`
- Format: JSON
- Auth: Laravel Sanctum, first-party SPA cookie mode
- Responses: top-level `data` key for resources
- Validation errors: HTTP `422` with `{ "message": string, "errors": { field: [messages] } }`
- Unauthenticated: HTTP `401`
- Forbidden: HTTP `403`
- Not found: HTTP `404` as JSON

The Laravel backend is API-only. `GET /` on the backend returns a small JSON service descriptor, not the Vue application.

## Cross-Origin and CSRF

The frontend and backend are deployed separately, so API requests are cross-origin and credentialed.

Backend configuration (`backend/.env`):

```dotenv
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173
CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173
SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173
```

- `backend/config/cors.php` allows `api/*` and `sanctum/csrf-cookie`, with `supports_credentials=true`.
- The frontend client is `frontend/src/services/apiClient.ts`; it sets `Accept: application/json`, `X-Requested-With`, `withCredentials`, and `withXSRFToken`.
- Before the first mutating request, the client requests `GET /sanctum/csrf-cookie`.
- Use the same hostname for both applications (`localhost` or `127.0.0.1`). Mixing hosts breaks cookie sharing.

## Implemented Endpoints

### Public

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/api/v1/health` | Health/version check |
| GET | `/sanctum/csrf-cookie` | Sanctum CSRF cookie |

### Authentication

| Method | Path | Body | Notes |
| --- | --- | --- | --- |
| POST | `/api/v1/auth/register` | `name`, `email`, `password`, `password_confirmation` | Creates a `user`; role cannot be supplied |
| POST | `/api/v1/auth/login` | `email`, `password`, optional `remember` | Throttled (`6`/min) |
| GET | `/api/v1/auth/me` | – | Requires `auth:sanctum` |
| POST | `/api/v1/auth/logout` | – | Requires `auth:sanctum`; returns `204` |

### Planner Onboarding

| Method | Path | Body | Notes |
| --- | --- | --- | --- |
| POST | `/api/v1/planner/onboarding/complete` | `name`, `timezone` | A01; requires `auth:sanctum`; idempotent; returns the updated user |

- `name`: required string, maximum 255 characters.
- `timezone`: required valid IANA timezone name, maximum 64 characters.
- The endpoint updates only the authenticated user. `role` and `user_id` in the request body are ignored.
- If onboarding is already complete, the existing name, timezone and completion timestamp are returned unchanged.
- Responses: `200` success, `401` unauthenticated, `422` validation error.

### Planner Daily Plan & Personalized Schedule (A02–A03)

| Method | Path | Body | Notes |
| --- | --- | --- | --- |
| GET | `/api/v1/planner/daily-plan/today` | – | A02; requires `auth:sanctum` and `role:user`; returns the current local-date plan, generating it once when absent |
| POST | `/api/v1/planner/daily-plan/today/items` | `title`, `category`, `start_time`, `end_time`, optional `description` | A03; adds a block, sorts by `start_time`, sets `personalized_at` |
| PUT / PATCH | `/api/v1/planner/daily-plan/today/items/{item}` | `title`, `category`, `start_time`, `end_time`, optional `description` | A03; updates an item on the user's today plan, re-sorts, sets `personalized_at` |
| DELETE | `/api/v1/planner/daily-plan/today/items/{item}` | – | A03; deletes an item on the user's today plan, reorders, sets `personalized_at` |

- The plan date is the authenticated user's current date in their stored IANA timezone.
- At most one plan exists per user per local date. Repeat `GET` requests return the same plan and blocks.
- New plans are generated from the deterministic template in `backend/config/planner.php`.
- `category` must be one of `routine`, `focus`, `break`, `meal`, `review`; `start_time` and `end_time` use `H:i` with `end_time` after `start_time`.
- Responses: `200` success, `401` unauthenticated, `403` administrator, `404` item not in user's today plan, `422` validation error or onboarding incomplete.

### Planner Tasks, Notes & Deadlines (A04–A06)

| Method | Path | Body / Query | Notes |
| --- | --- | --- | --- |
| GET | `/api/v1/planner/tasks` | optional `?date=Y-m-d` | A04; lists user's tasks for the given or current local date |
| POST | `/api/v1/planner/tasks` | `title`, optional `priority`, `task_date`, `due_at` | A04; creates a task (`201`); `priority` in `low\|medium\|high` |
| PUT / PATCH | `/api/v1/planner/tasks/{task}` | optional `title`, `priority`, `task_date`, `due_at`, `completed` | A04; updates owned task or toggles completion |
| DELETE | `/api/v1/planner/tasks/{task}` | – | A04; deletes owned task (`204`) |
| PUT / PATCH | `/api/v1/planner/tasks/{task}/notes` | `notes` (nullable, max 5000) | A05; updates or clears task notes |
| GET | `/api/v1/planner/deadlines` | – | A06; lists up to 20 incomplete owned tasks with `due_at`, ordered by `due_at` |

- Responses: `200`/`201`/`204` success, `401` unauthenticated, `403` non-owner or administrator, `422` validation error.

### Planner Daily Time Tracker (A07)

| Method | Path | Body / Query | Notes |
| --- | --- | --- | --- |
| GET | `/api/v1/planner/time-entries` | optional `?date=Y-m-d` | A07; lists user's entries for the date plus `meta.date` and `meta.total_minutes` |
| POST | `/api/v1/planner/time-entries` | `title`, `minutes` (1–1440), optional `entry_date` | A07; logs a time entry (`201`) |
| PUT / PATCH | `/api/v1/planner/time-entries/{timeEntry}` | optional `title`, `minutes`, `entry_date` | A07; updates owned time entry |
| DELETE | `/api/v1/planner/time-entries/{timeEntry}` | – | A07; deletes owned time entry (`204`) |

### Time Tools — Alarms, Pomodoro & Scheduler (B01–B03)

Requires `auth:sanctum` and `role:user`.

| Method | Path | Body / Query | Notes |
| --- | --- | --- | --- |
| GET | `/api/v1/time-tools/alarms` | – | B01; lists user's alarms ordered by `alarm_time` |
| POST | `/api/v1/time-tools/alarms` | `label`, `alarm_time` (`H:i`), optional `days_of_week`, `enabled` | B01; creates alarm (`201`) |
| PUT / PATCH | `/api/v1/time-tools/alarms/{alarm}` | optional `label`, `alarm_time`, `days_of_week`, `enabled` | B01; updates owned alarm |
| DELETE | `/api/v1/time-tools/alarms/{alarm}` | – | B01; deletes owned alarm (`204`) |
| GET | `/api/v1/time-tools/pomodoro/sessions` | – | B02; lists latest 20 sessions + `meta` daily focus totals |
| POST | `/api/v1/time-tools/pomodoro/sessions` | `label`, optional `mode`, `focus_minutes`, `break_minutes` | B02; starts a session (`201`) and pauses any active one |
| PUT / PATCH | `/api/v1/time-tools/pomodoro/sessions/{pomodoroSession}` | `action` (`pause\|resume\|complete\|cancel`) | B02; transitions owned session state |
| DELETE | `/api/v1/time-tools/pomodoro/sessions/{pomodoroSession}` | – | B02; deletes owned session (`204`) |
| GET | `/api/v1/time-tools/scheduler` | optional `?date=Y-m-d` or `?from=Y-m-d&to=Y-m-d` | B03; lists upcoming or filtered scheduled events |
| POST | `/api/v1/time-tools/scheduler` | `title`, `scheduled_date`, `start_time`, `end_time`, optional `notes` | B03; schedules event (`201`) |
| PUT / PATCH | `/api/v1/time-tools/scheduler/{scheduledEvent}` | optional `title`, `scheduled_date`, `start_time`, `end_time`, `notes`, `status` | B03; updates owned event |
| DELETE | `/api/v1/time-tools/scheduler/{scheduledEvent}` | – | B03; deletes owned event (`204`) |

### Motivation — Affirmations & Quotes (C01–C03)

Requires `auth:sanctum` and `role:user`.

| Method | Path | Body / Query | Notes |
| --- | --- | --- | --- |
| GET | `/api/v1/motivation/affirmations/today` | – | C01; returns today's local-date affirmation, generating once when absent |
| GET | `/api/v1/motivation/affirmations` | optional `?favorites=1` | C01; lists recent 20 daily affirmations |
| PUT / PATCH | `/api/v1/motivation/affirmations/{dailyAffirmation}` | optional `acknowledged`, `is_favorite` | C01; marks affirmed or favorites owned daily affirmation |
| GET | `/api/v1/motivation/dynamic-affirmations` | optional `?context=...&favorites=1` | C02; lists up to 30 items + `meta.time_of_day` |
| POST | `/api/v1/motivation/dynamic-affirmations/generate` | `context`, optional `custom_cue` | C02; generates adaptive affirmation (`201`) |
| POST | `/api/v1/motivation/dynamic-affirmations` | `context`, `text`, optional `custom_cue` | C02; creates custom affirmation (`201`) |
| PUT / PATCH | `/api/v1/motivation/dynamic-affirmations/{dynamicAffirmation}` | optional `context`, `text`, `custom_cue`, `is_favorite` | C02; updates owned dynamic affirmation |
| DELETE | `/api/v1/motivation/dynamic-affirmations/{dynamicAffirmation}` | – | C02; deletes owned dynamic affirmation (`204`) |
| GET | `/api/v1/motivation/quotes/today` | – | C03; returns today's local-date quote, generating once when absent |
| GET | `/api/v1/motivation/quotes` | optional `?favorites=1` | C03; lists recent 20 daily quotes |
| PUT / PATCH | `/api/v1/motivation/quotes/{dailyQuote}` | `is_favorite` | C03; toggles favorite on owned daily quote |

### Finance — Income & Expenses (D01–D04)

Requires `auth:sanctum` and `role:user`. All Finance records are strictly private to the owning user.

| Method | Path | Body / Query | Notes |
| --- | --- | --- | --- |
| GET | `/api/v1/finance/income-sources` | optional `?active=1\|0` | D01; lists user's income sources |
| POST | `/api/v1/finance/income-sources` | `name`, `type`, `amount`, `frequency`, optional `currency`, `is_active`, `start_date`, `end_date`, and D02 fields | D01; creates income source (`201`) |
| PUT / PATCH | `/api/v1/finance/income-sources/{incomeSource}` | optional income source fields | D01; updates owned income source |
| PUT / PATCH | `/api/v1/finance/income-sources/{incomeSource}/details` | optional `payer_name`, `payment_method`, `pay_day`, `tax_rate`, `notes`, `custom_fields` | D02; updates custom income details |
| DELETE | `/api/v1/finance/income-sources/{incomeSource}` | – | D01; deletes owned income source (`204`) |
| GET | `/api/v1/finance/income-projection` | optional `?months=1..12&currency=USD` | D03; calculates recurring gross/net, annual, and month-by-month projections |
| GET | `/api/v1/finance/expenses` | optional `?month=Y-m`, `?date=Y-m-d`, `?category=...`, `?all=1` | D04; lists expenses + `meta.totals_by_currency` and `meta.category_totals` |
| POST | `/api/v1/finance/expenses` | `title`, `category`, `amount`, optional `currency`, `expense_date`, `payment_method`, `notes` | D04; logs manual expense (`201`) |
| PUT / PATCH | `/api/v1/finance/expenses/{expense}` | optional expense fields | D04; updates owned expense |
| DELETE | `/api/v1/finance/expenses/{expense}` | – | D04; deletes owned expense (`204`) |

### Personal Well-being — Mood & Check-ins (E01–E04)

Requires `auth:sanctum` and `role:user`. All Well-being records are strictly private to the owning user.

| Method | Path | Body / Query | Notes |
| --- | --- | --- | --- |
| GET | `/api/v1/well-being/mood-entries` | optional `?date=Y-m-d`, `?month=Y-m`, `?mood=...`, `?with_notes=1` | E01; lists mood entries + `meta.average_score`, `meta.mood_counts`, `meta.latest_mood` |
| POST | `/api/v1/well-being/mood-entries` | `mood`, optional `entry_date`, `energy_level`, `stress_level`, `tags`, `notes` | E01; logs a mood entry (`201`) |
| PUT / PATCH | `/api/v1/well-being/mood-entries/{moodEntry}` | optional mood entry fields | E01; updates owned mood entry |
| PUT / PATCH | `/api/v1/well-being/mood-entries/{moodEntry}/notes` | `notes` (nullable, max 5000) | E02; updates or clears mood notes |
| DELETE | `/api/v1/well-being/mood-entries/{moodEntry}` | – | E01; deletes owned mood entry (`204`) |
| GET | `/api/v1/well-being/adaptive-questions` | optional `?mood=...` | E03; lists reflections + `meta.time_of_day` and `meta.recommended_mood` |
| POST | `/api/v1/well-being/adaptive-questions/prompt` | optional `mood`, `answer` | E03; generates mood- and time-adaptive question (`201`) |
| PUT / PATCH | `/api/v1/well-being/adaptive-questions/{moodReflection}` | `answer` (nullable, max 5000) | E03; saves or updates reflection answer |
| DELETE | `/api/v1/well-being/adaptive-questions/{moodReflection}` | – | E03; deletes owned reflection (`204`) |
| GET | `/api/v1/well-being/check-ins` | – | E04; lists scheduled check-ins + timezone/weekday `meta` |
| POST | `/api/v1/well-being/check-ins` | `title`, `check_in_time` (`H:i`), optional `days_of_week`, `prompt_note`, `enabled` | E04; schedules check-in (`201`) |
| PUT / PATCH | `/api/v1/well-being/check-ins/{wellBeingCheckIn}` | optional fields or `mark_completed: true` | E04; updates or completes check-in |
| DELETE | `/api/v1/well-being/check-ins/{wellBeingCheckIn}` | – | E04; deletes owned check-in (`204`) |

## User Resource

Successful auth and onboarding responses return:

```json
{
  "data": {
    "id": 1,
    "name": "Jane Planner",
    "email": "jane@example.com",
    "role": "user",
    "timezone": "Asia/Manila",
    "onboarding_completed_at": "2026-12-13T00:00:00+00:00",
    "email_verified_at": "2026-12-13T00:00:00+00:00",
    "created_at": "2026-12-13T00:00:00+00:00"
  }
}
```

Health response:

```json
{
  "status": "ok",
  "app": "Daily Planner",
  "api": "v1",
  "time": "2026-12-13T00:00:00+00:00"
}
```

Daily plan response:

```json
{
  "data": {
    "id": 1,
    "date": "2026-12-14",
    "timezone": "Asia/Manila",
    "generated_at": "2026-12-13T16:30:00+00:00",
    "personalized_at": null,
    "items": [
      {
        "id": 1,
        "title": "Morning kickoff",
        "description": "Review your priorities and set an intention for the day.",
        "category": "routine",
        "start_time": "08:00",
        "end_time": "08:30",
        "position": 0
      }
    ]
  }
}
```

## Planned Endpoint Organization

These endpoints are **not implemented yet**, except for the A01 and A02 planner endpoints. They document the intended organization for later phases.

| Area | Example prefix |
| --- | --- |
| Daily planning | `/api/v1/planner/...` (A01–A07 implemented) |
| Time tools | `/api/v1/time-tools/...` (B01–B03 implemented) |
| Motivation | `/api/v1/motivation/...` (C01–C03 implemented) |
| Finance | `/api/v1/finance/...` (D01–D04 implemented) |
| Well-being | `/api/v1/well-being/...` (E01–E04 implemented) |
| Admin reporting | `/api/v1/admin/...` (read-only, role protected) |

Naming rules:

- Resources are plural nouns (`tasks`, `expenses`, `mood-entries`).
- Version changes create `/api/v2` alongside v1; existing endpoints are not silently renamed.
- Every personal endpoint must be scoped to the authenticated user on the server.
- Admin routes use `role:admin` and must not expose mutation of personal records.
- List endpoints must paginate large datasets and use eager loading where relationships are returned.

## Error and State Handling

The frontend normalizes API failures through `frontend/src/services/apiError.ts`. Pages display loading, empty, success and error states with reusable components rather than ad hoc markup.

Backend routes live in `backend/app/Modules/*/Routes/api.php` and `backend/app/Shared/Routes/api.php`; all are loaded under `/api/v1` by `backend/routes/api.php`.
