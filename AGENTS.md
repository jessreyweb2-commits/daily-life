# AGENTS.md

Guidance for AI coding agents working in the **Daily Planner** repository.

## Project Overview

Daily Planner consists of two independent applications in one repository:

- **`backend/`** — Laravel 12 API (PHP 8.2+, MySQL/MariaDB in dev, Laravel Sanctum SPA cookie auth), organized as a modular monolith.
- **`frontend/`** — Vue 3 + TypeScript SPA (Vite, Tailwind CSS v4, Pinia, Vue Router, Axios).

There is **no Vite dev proxy** and **no SPA shell served by Laravel**. The Vue app calls Laravel directly over cross-origin HTTP with credentials (`/api/v1`, `http://localhost:5173` -> `http://localhost:8000`).

### Current Scope (`docs/features.md`)

- **Implemented:**
  - **Group A (A01–A07):** Onboarding, Automatic Daily Planner, Personalized Schedule, Priority Task Manager, Task Notes, Deadline Tracker, Daily Time Tracker.
  - **Group B (B01–B03):** Alarm Clock, Pomodoro Timer, Scheduler.
  - **Group C (C01–C03):** Daily Affirmations, Dynamic Affirmations, Daily Quotes.
  - **Group D (D01–D04):** Finance (Income Source Management, Custom Income Details, Automatic Income Projection, Manual Expense Tracker — private).
  - **Group E (E01–E04):** Personal Well-being (Daily Mood Tracker, Mood Notes, Adaptive Mood Questions, Scheduled Check-ins — private).
- **Scope rule:** Only implement approved feature IDs from `docs/features.md`. Do not invent requirements or implement deferred features without explicit approval.

---

## Repository Structure

```text
daily-life/
├── backend/
│   ├── app/
│   │   ├── Enums/Role.php               # admin | user
│   │   ├── Http/Middleware/             # EnsureRole, etc.
│   │   ├── Models/User.php              # Core user model (stays in app/Models for Laravel/Sanctum)
│   │   ├── Modules/
│   │   │   ├── Auth/                    # Implemented (register, login, me, logout)
│   │   │   ├── Planner/                 # Implemented (A01–A07)
│   │   │   ├── TimeTools/               # Implemented (B01–B03)
│   │   │   ├── Motivation/              # Implemented (C01–C03)
│   │   │   ├── Finance/                 # Implemented (D01–D04, strictly private)
│   │   │   ├── WellBeing/               # Implemented (E01–E04, strictly private)
│   │   │   └── Calendar/, Notifications/, Projects/, Reports/, Tasks/, Users/  # Reserved scaffolds
│   │   ├── Providers/ModuleServiceProvider.php  # Auto-registers Modules/*/Providers/*ServiceProvider.php
│   │   └── Shared/                      # Shared Controllers (health), Policies (OwnedResourcePolicy), Traits (BelongsToUser), Routes
│   ├── config/planner.php               # Deterministic A02 daily plan template
│   ├── database/                        # Migrations, factories, seeders
│   ├── routes/api.php                   # Mounts Shared/Routes/api.php + Modules/*/Routes/api.php under /api/v1
│   ├── tests/                           # Feature & Unit tests (SQLite :memory:)
│   └── phpunit.xml
├── frontend/
│   ├── src/
│   │   ├── modules/
│   │   │   ├── auth/, dashboard/, planner/, time-tools/, motivation/, finance/, wellbeing/  # Implemented
│   │   │   └── calendar/, notifications/, projects/, reports/, tasks/, users/  # Reserved scaffolds
│   │   ├── shared/                      # components/, composables/, constants/, layouts/AppLayout.vue, types/, utils/, views/
│   │   ├── services/apiClient.ts        # Centralized Axios client (withCredentials, CSRF)
│   │   ├── services/apiError.ts         # Error normalization
│   │   ├── router/index.ts              # Lazy-loaded routes & UX guards
│   │   └── stores/index.ts              # Pinia instance
│   └── package.json
├── docs/                                # Authoritative project docs (see Reference Docs below)
├── debugs/                              # backend.log & frontend.log (reference only, never specs)
└── README.md
```

---

## Architecture & Coding Rules

### Backend (`backend/`)

- **Modular discovery:**
  - Place feature modules in `backend/app/Modules/<Module>/` (`Controllers`, `Models`, `Policies`, `Providers`, `Requests`, `Resources`, `Routes`, `Services`).
  - Module routes in `app/Modules/*/Routes/api.php` are automatically loaded under `/api/v1` by `backend/routes/api.php`.
  - Module providers in `app/Modules/*/Providers/*ServiceProvider.php` are automatically registered by `ModuleServiceProvider`.
- **Module boundaries:** Keep table/model ownership inside each module. Cross-module calls must use public services or shared contracts—never another module's controllers, requests, or internal models.
- **Request flow:** Route -> Middleware (`auth:sanctum`, `role:...`) -> Form Request validation -> thin Controller -> Module Service -> Model -> API Resource (`data` top-level key).
- **Authorization & ownership:**
  - Personal models must use `App\Shared\Traits\BelongsToUser` and a policy extending `App\Shared\Policies\OwnedResourcePolicy`.
  - **Always scope personal queries to the authenticated user** (`user_id`); never rely on policies or frontend checks alone.
  - Registration always assigns `Role::User` (`user`); ignore any client-supplied `role` or `user_id`.
  - `OwnedResourcePolicy` allows admins read-only inspection (`viewAny`/`view`) where applicable and denies `create`/`update`/`delete`. Personal planner, time-tools, and motivation routes also enforce `role:user`. Never grant admin CRUD on private finance or mood data.
- **Dates & timezones:** Validate IANA timezones server-side and resolve "today" in the user's stored timezone. Note that SQLite in-memory tests store `Y-m-d` date columns (e.g., `daily_plans.plan_date`) as strings—avoid adding Eloquent `date` casts that serialize as `Y-m-d 00:00:00` on SQLite and break equality lookups.
- **Testing:** Keep tests in `backend/tests/` for PHPUnit discovery. Tests run against SQLite `:memory:` (`backend/phpunit.xml`), never local MySQL. Always add tests for auth, authorization, and ownership when adding endpoints.

### Frontend (`frontend/`)

- **API calls:** Never call `axios` or `fetch` directly inside Vue components. Route all calls through `frontend/src/modules/<module>/services/` -> `frontend/src/services/apiClient.ts`, and normalize errors via `apiError.ts` / `useApiError`.
- **Routing & splitting:** Lazy-load feature views in `frontend/src/router/index.ts`. Do not eagerly load feature data on app startup.
- **Shared UI & responsiveness:** Reuse `frontend/src/shared/` (`components`, `composables`, `layouts/AppLayout.vue`, `constants`, `types`) before adding new primitives. Maintain one responsive layout without duplicating desktop/mobile business logic.
- **Security boundary:** Router guards (auth, onboarding) are UX-only; Laravel is authoritative.

---

## Development & Verification Commands

Run **backend commands from `backend/`** and **frontend commands from `frontend/`**.

> **Windows / PowerShell note:** PowerShell execution policy may block `npm.ps1`. Use `npm.cmd` or `cmd /c "npm ..."`.
> **Origin note:** Always use `localhost` (not a mix of `localhost` and `127.0.0.1`) for both apps so Sanctum session cookies and CSRF tokens work.

### Backend (`cd backend`)

```powershell
php artisan migrate:status
php artisan test
vendor\bin\pint --test        # or vendor\bin\pint to format
```

- Start dev server: `php artisan serve` (`http://localhost:8000`)
- Run focused tests: `php artisan test --filter=<TestName>`

### Frontend (`cd frontend`)

```powershell
cmd /c "npm run typecheck"
cmd /c "npm run build"
```

- Start dev server: `cmd /c "npm run dev"` (`http://localhost:5173`)

---

## Operational Guardrails

- Inspect existing files and conventions before making edits. Prefer minimal, reviewable changes.
- Never commit `.env` files or secrets; only `.env.example` files belong in version control.
- Never modify database schemas without a Laravel migration.
- Never weaken authorization/ownership checks to make a test pass.
- Update relevant files in `docs/` (`tasks.md`, `api.md`, `features.md`, `architecture.md`, `debugs.md`) when behavior, endpoints, or setup change.

## Reference Docs

- [`README.md`](README.md) — Setup, environment variables, and manual verification checklist
- [`docs/architecture.md`](docs/architecture.md) — Modular monolith layout, auth/onboarding/planner flows
- [`docs/rules.md`](docs/rules.md) — Strict backend, frontend, and scope rules
- [`docs/api.md`](docs/api.md) — API conventions, payload formats, and implemented `/api/v1` endpoints
- [`docs/features.md`](docs/features.md) — Approved feature IDs (A01–E04) and current status
- [`docs/tasks.md`](docs/tasks.md) — Completed work, latest test/build verification, and known items
- [`docs/debugs.md`](docs/debugs.md) — Troubleshooting procedures and known local/framework issues
- [`docs/prompts.md`](docs/prompts.md) — Reusable AI-agent prompt templates
