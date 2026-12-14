# Architecture

## Overview

Daily Planner is split into two independently run applications:

- `backend/` — Laravel 12 API, organized as a modular monolith.
- `frontend/` — Vue 3 single-page application built with Vite and TypeScript.

Both applications are served separately. The Vue app calls the API over HTTP; it has no database access and Laravel does not serve the SPA shell.

- Backend: Laravel 12, PHP 8.2+, MySQL/MariaDB, Sanctum
- Frontend: Vue 3, TypeScript, Vite, Tailwind CSS v4, Pinia, Vue Router, Axios
- API prefix: `/api/v1`
- Auth: Sanctum SPA cookie mode with credentialed CORS

## Repository Structure

```text
Daily Planner/
├── backend/
│   ├── app/
│   │   ├── Enums/
│   │   ├── Http/Middleware/
│   │   ├── Models/User.php       Laravel core user model
│   │   ├── Modules/
│   │   │   ├── Auth/             implemented
│   │   │   ├── Planner/          A01–A07 implemented
│   │   │   ├── TimeTools/        B01–B03 implemented
│   │   │   ├── Motivation/       C01–C03 implemented
│   │   │   ├── Finance/          D01–D04 implemented
│   │   │   ├── WellBeing/        E01–E04 implemented
│   │   │   ├── Users/            reserved target module
│   │   │   ├── Tasks/            reserved target module
│   │   │   ├── Projects/         reserved target module
│   │   │   ├── Calendar/         reserved target module
│   │   │   ├── Notifications/    reserved integration module
│   │   │   └── Reports/          reserved admin reporting module
│   │   ├── Providers/
│   │   └── Shared/
│   │       ├── Controllers/      health endpoint
│   │       ├── Policies/         OwnedResourcePolicy
│   │       ├── Traits/           BelongsToUser
│   │       ├── Routes/           shared API routes
│   │       ├── Services/         reserved
│   │       ├── Exceptions/       reserved
│   │       └── Helpers/          reserved
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── routes/
│   ├── storage/
│   ├── tests/
│   ├── composer.json
│   └── artisan
│
├── frontend/
│   ├── public/
│   ├── src/
│   │   ├── modules/
│   │   │   ├── auth/             views, services, stores
│   │   │   ├── dashboard/        views, services
│   │   │   ├── planner/          onboarding (A01), daily-plan (A02–A03), tasks (A04–A06), time-tracker (A07)
│   │   │   ├── time-tools/       alarm clock (B01), pomodoro timer (B02), scheduler (B03)
│   │   │   ├── motivation/       daily affirmations (C01), dynamic affirmations (C02), daily quotes (C03)
│   │   │   ├── finance/          income sources (D01), custom details (D02), projections (D03), expense tracker (D04)
│   │   │   ├── wellbeing/        mood tracker (E01), mood notes (E02), adaptive questions (E03), check-ins (E04)
│   │   │   ├── users/            reserved target module
│   │   │   ├── tasks/            reserved target module
│   │   │   ├── projects/         reserved target module
│   │   │   ├── calendar/         reserved target module
│   │   │   ├── notifications/    reserved integration module
│   │   │   └── reports/          reserved reporting module
│   │   ├── shared/
│   │   │   ├── components/       navigation, UI primitives
│   │   │   ├── composables/      useApiError
│   │   │   ├── constants/        shared navigation config
│   │   │   ├── layouts/          AppLayout
│   │   │   ├── types/            shared API types
│   │   │   ├── utils/            shared helpers
│   │   │   └── views/            NotFoundPage
│   │   ├── router/               lazy routes and guards
│   │   ├── services/             centralized API client/errors
│   │   ├── stores/               Pinia instance
│   │   ├── assets/
│   │   ├── App.vue
│   │   └── main.ts
│   ├── index.html
│   ├── package.json
│   └── vite.config.ts
│
├── docs/
├── debugs/
└── README.md
```

The target module names requested for the architecture update are present. Because the approved feature scope uses different domains, the implemented/approved modules remain `Planner`, `TimeTools`, `Motivation`, `Finance` and `WellBeing`; the extra target modules (`Users`, `Tasks`, `Projects`, `Calendar`, `Notifications`, `Reports`) are reserved scaffolds and contain no business features.

`App\Models\User` stays in Laravel's conventional model location because authentication, Sanctum, factories and framework wiring depend on it. The reserved `Users` module is for future user-administration behavior.

## Request Workflow

```text
Vue view
  -> module service (frontend/src/modules/<module>/services)
  -> centralized client (frontend/src/services/apiClient.ts)
  -> cross-origin HTTP request with credentials
  -> Laravel middleware (api, CORS, stateful, auth:sanctum, role)
  -> Form Request validation
  -> Controller
  -> module service / domain logic
  -> Model / database
  -> API Resource
  -> JSON response
  -> Vue UI
```

Components must not call axios or `fetch` directly. Feature services own API calls.

## Frontend Architecture

- Feature code lives under `frontend/src/modules/<module>/` with `views`, `services`, `stores`, `composables`, `types` and module-local components where needed.
- Reusable UI, layouts, navigation, shared types and composables live under `frontend/src/shared/`.
- The centralized client lives in `frontend/src/services/apiClient.ts`; normalized errors live in `frontend/src/services/apiError.ts`.
- The Pinia instance is created in `frontend/src/stores/index.ts`; feature stores remain inside their modules.
- Routes use lazy dynamic imports in `frontend/src/router/index.ts` so feature chunks load on demand.
- Vite builds separate route chunks; the dashboard, auth pages and onboarding are not bundled into the initial entry where possible.
- All modules use the same responsive layout strategy; desktop/mobile differences are presentation-only.

## Backend Architecture

- Business modules live in `backend/app/Modules/<Module>/`.
- Shared infrastructure lives in `backend/app/Shared/`.
- Controllers stay thin and delegate to module services.
- Validation uses Form Requests.
- Personal data models use `BelongsToUser` and policies extending `OwnedResourcePolicy`.
- API responses use Resources.
- Routes are versioned under `/api/v1`.
- Module routes are discovered from `backend/app/Modules/*/Routes/api.php`; shared routes are required from `backend/app/Shared/Routes/api.php`.
- Module service providers are discovered from `backend/app/Modules/*/Providers/*ServiceProvider.php`.
- Tests remain in `backend/tests/` so Laravel's standard PHPUnit discovery continues to work.

Module boundaries:

- A module owns its tables and internal classes.
- Cross-module calls go through public services or shared contracts.
- Modules must not reach into another module's controllers, requests or internal models.
- Shared code belongs in `app/Shared` only when it is genuinely reusable.

## Authorization Foundation

- `users.role` is `admin` or `user` (default `user`), cast to `App\Enums\Role`.
- Public registration always assigns `user`; the role cannot be supplied by clients.
- `role:<roles>` middleware (`EnsureRole`) restricts routes.
- `App\Shared\Policies\OwnedResourcePolicy` is the required base policy for personal records:
  - administrators may `viewAny` / `view` for verification and reporting;
  - administrators are denied `create`, `update`, `delete`, `restore`, `forceDelete`;
  - users may write only records whose `user_id` matches their own.
- `App\Shared\Traits\BelongsToUser` provides a `user()` relation and `ownedBy()` query scope.
- Every personal query must be scoped to the authenticated user; policies alone are not a substitute for scoped queries.

## Authentication Flow

1. The frontend requests `GET http://localhost:8000/sanctum/csrf-cookie` with credentials.
2. `POST /api/v1/auth/login` or `register` starts a stateful Sanctum session.
3. Subsequent requests send the session cookie and `X-XSRF-TOKEN` header.
4. The router asks `GET /api/v1/auth/me` once per page load to hydrate the Pinia auth store.
5. `logout` invalidates the session and deletes the current personal access token when one is used.

Cross-origin configuration:

- `backend/.env` lists the frontend origins in `CORS_ALLOWED_ORIGINS` and `SANCTUM_STATEFUL_DOMAINS`.
- `backend/config/cors.php` enables credentials for `api/*` and `sanctum/csrf-cookie`.
- The frontend uses `withCredentials: true` and `withXSRFToken: true`.
- Use the same hostname for both apps (`localhost` or `127.0.0.1`); mixing them changes the cookie origin.

## Onboarding Flow (A01)

1. After registration or login, the SPA hydrates the auth store from `GET /api/v1/auth/me`.
2. If the user has the `user` role and `onboarding_completed_at` is null, the router redirects to `/onboarding`.
3. The page collects a display name and validated IANA timezone through `frontend/src/modules/planner/onboarding/services/onboardingService.ts`.
4. `POST /api/v1/planner/onboarding/complete` updates only the authenticated user and returns the updated `UserResource`.
5. The auth store is updated and the user continues to the dashboard.
6. Administrators bypass onboarding because they do not maintain personal planner records.

The backend operation is idempotent: if onboarding is already complete, the existing profile and timestamp are returned unchanged. The frontend guard improves navigation only; authorization remains enforced by `auth:sanctum` and the server-side service.

## Automatic Daily Plan & Personalized Schedule Flow (A02–A03)

1. A regular user opens `/planner/today`; the route is lazy-loaded and gated by the auth/onboarding guards.
2. `frontend/src/modules/planner/daily-plan/services/dailyPlanService.ts` calls `GET /api/v1/planner/daily-plan/today`.
3. `DailyPlanController` authorizes the `create` ability through `DailyPlanPolicy`; administrators are denied.
4. `DailyPlanService` resolves the current local date from the user's stored IANA timezone.
5. Inside a database transaction, the service returns the existing plan for that user and date, or creates one plan plus its ordered blocks from `backend/config/planner.php`.
6. For A03, `POST /api/v1/planner/daily-plan/today/items`, `PUT|PATCH /api/v1/planner/daily-plan/today/items/{item}`, and `DELETE /api/v1/planner/daily-plan/today/items/{item}` delegate to `DailyPlanService` (`addItem`, `updateItem`, `deleteItem`), authorize `update` via `DailyPlanPolicy`, record `personalized_at`, and re-sort blocks by `start_time`.
7. `DailyPlanResource` returns the date, timezone, generation timestamp, `personalized_at` timestamp, and ordered blocks.

Data rules:

- `daily_plans` stores one row per `(user_id, plan_date)` with a timezone snapshot, `generated_at`, and nullable `personalized_at`.
- `daily_plan_items` stores the ordered title, description, category and start/end time for each block.
- Plans are personal data and use `BelongsToUser`; `DailyPlanPolicy` extends `OwnedResourcePolicy`.
- The client cannot choose the plan date or owner. Existing plans are snapshots: changing `config/planner.php` only affects newly generated days.
- Browser navigation and planner links are filtered for administrators; the backend `role:user` middleware and policy remain authoritative.

## Tasks, Notes, Deadlines & Time Tracking Flow (A04–A07)

- **Tasks & Notes (A04–A05):** `tasks` stores user-owned tasks (`title`, `notes`, `priority` enum, `task_date` `Y-m-d` string, nullable `due_at`, `completed_at`). `TaskPolicy` extends `OwnedResourcePolicy`. `TaskService` orders tasks with incomplete items first, then `high` > `medium` > `low`, then `due_at`. Dedicated `/api/v1/planner/tasks/{task}/notes` handles task notes.
- **Deadline Tracker (A06):** `TaskController::deadlines` returns up to 20 incomplete owned tasks with `due_at` ordered chronologically. `TaskResource` computes `deadline_status` (`overdue`, `due_today`, `upcoming`, `completed`, `none`) in the user's stored IANA timezone.
- **Daily Time Tracker (A07):** `time_entries` stores user-owned entries (`title`, `entry_date` `Y-m-d` string, `minutes` 1–1440). `TimeEntryPolicy` extends `OwnedResourcePolicy`. `TimeEntryController::index` lists entries for a local date and returns `meta.date` and `meta.total_minutes`.

## Performance and Scalability

- Vue Router lazy loading and Vite code splitting keep the initial bundle small.
- Feature services and dashboard data load only when their route is visited.
- Future list endpoints must paginate large datasets.
- Future queries must use eager loading to avoid N+1 issues and indexes for ownership/date filters.
- Avoid loading all dashboard resources during application initialization.
- Cache only where invalidation is well understood; do not add infrastructure prematurely.
- The shared database remains appropriate for the modular monolith. Module-specific table ownership keeps future extraction possible without microservices.

## Responsive Strategy

`AppLayout` provides a sticky header, desktop navigation (`md:flex`) and a mobile drawer (`md:hidden`). Content uses a max-width container and responsive grids. Forms and tables must use fluid widths and horizontal scrolling on small screens. No separate desktop/mobile business logic is allowed.

## Environment Separation

- Backend environment: `backend/.env` / `backend/.env.example` (database, Sanctum, CORS, app URL, admin seed).
- Frontend environment: `frontend/.env` / `frontend/.env.example` (API base URL, CSRF cookie URL, app name).
- Never commit real environment secrets. Frontend environment values are public build-time configuration.
