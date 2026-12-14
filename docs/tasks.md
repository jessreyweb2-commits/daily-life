# Tasks

Last updated: 2026-12-14

## Setup Phase — Completed

- [x] Inspect environment and empty repository.
- [x] Scaffold Laravel 12 (`^12.0`) with Composer.
- [x] Install Sanctum and publish its configuration/migration.
- [x] Configure MySQL (`daily_planner`), Sanctum stateful domains and app name.
- [x] Create MySQL database and run migrations, including `users.role`.
- [x] Add `Role` enum (`admin`, `user`) and `EnsureRole` middleware.
- [x] Add ownership policy/trait foundation.
- [x] Build `/api/v1` routing with module route discovery and `ModuleServiceProvider`.
- [x] Implement Auth module: register, login (throttled), me, logout.
- [x] Add health endpoint `/api/v1/health`.
- [x] Configure Sanctum SPA statefulness and API-only fallback behavior.
- [x] Build Vue 3 + TypeScript app with Vite, Tailwind v4, Pinia, Vue Router.
- [x] Add centralized API client, error normalization, auth store and route guards.
- [x] Add responsive `AppLayout`, desktop/mobile navigation, form/button/state components.
- [x] Add login, registration, dashboard placeholder and 404 pages.
- [x] Scaffold approved A–E feature modules.
- [x] Add `docs/` files and `debugs/` logs.
- [x] Add tests for health, auth, roles and ownership policy.
- [x] Configure PHPUnit to use in-memory SQLite.

## Architecture Migration — Completed

- [x] Move the Laravel application to `backend/`.
- [x] Move the Vue application to `frontend/` as an independent Vite project.
- [x] Move shared backend infrastructure to `backend/app/Shared/` with `Controllers`, `Policies`, `Traits`, `Routes`, `Services`, `Exceptions` and `Helpers`.
- [x] Keep Laravel's core `App\Models\User` in `app/Models` for framework authentication/factory compatibility.
- [x] Add reserved target backend modules: `Users`, `Tasks`, `Projects`, `Calendar`, `Notifications`, `Reports`.
- [x] Reorganize frontend source into `src/modules`, `src/shared`, `src/services`, `src/router`, `src/stores` and `src/assets`.
- [x] Add reserved target frontend modules: `users`, `tasks`, `projects`, `calendar`, `notifications`, `reports`.
- [x] Preserve approved feature modules: `Planner`, `TimeTools`, `Motivation`, `Finance`, `WellBeing`.
- [x] Replace the Vite proxy with direct cross-origin API calls through `frontend/src/services/apiClient.ts`.
- [x] Add backend CORS configuration with credentials.
- [x] Configure Sanctum stateful domains for the independent frontend origins.
- [x] Separate backend and frontend `.env` / `.env.example` files.
- [x] Remove obsolete Laravel Vite plugin/package and SPA shell.
- [x] Update all imports, routes, aliases, autoloading and package configuration.
- [x] Update root `.gitignore` and application documentation.

## A01 Onboarding — Completed

- [x] Add nullable `users.timezone` and `users.onboarding_completed_at` migration.
- [x] Add `User` timezone fillable, completion cast and `hasCompletedOnboarding()` helper.
- [x] Expose `timezone` and `onboarding_completed_at` through `UserResource`.
- [x] Implement Planner onboarding request, transaction-backed service, controller and route.
- [x] Enforce authenticated-only, idempotent completion for the current user.
- [x] Add backend tests for completion, idempotency, validation, guest access, ownership and resource fields.
- [x] Add onboarding TypeScript types and feature service through the centralized API client.
- [x] Add `needsOnboarding`, `setUser` and onboarding redirects to the auth store/router.
- [x] Build responsive three-step onboarding page with loading, error and success states.
- [x] Update dashboard to mark A01 available.
- [x] Update feature/API/architecture/rules documentation.

## A02 Automatic Daily Planner — Completed

- [x] Add `daily_plans` and `daily_plan_items` migration with one plan per user per local date.
- [x] Add Planner `DailyPlan` / `DailyPlanItem` models and ordered item relationship.
- [x] Add automatic nine-block template in `backend/config/planner.php`.
- [x] Add local-date, timezone-aware, transaction-backed `DailyPlanService` with idempotent generation.
- [x] Add `GET /api/v1/planner/daily-plan/today`, protected by `auth:sanctum` and `role:user`.
- [x] Add `DailyPlanPolicy`, module provider registration and API resources.
- [x] Add backend tests for local-date generation, idempotency, per-user isolation, new days, incomplete onboarding, guests and administrators.
- [x] Add frontend daily-plan types and service through the centralized API client.
- [x] Build responsive read-only daily timeline with local-date formatting, category styling, loading, error, empty and administrator states.
- [x] Add lazy-loaded `/planner/today` route and role-filtered navigation.
- [x] Update dashboard to mark A02 available and link to today's plan.
- [x] Update feature/API/architecture/task documentation.

## A03–A07 Daily Planning — Completed

- [x] **A03 Personalized Schedule**: `personalized_at` migration, `DailyPlanService` item add/update/delete with `start_time` reordering, `DailyPlanController` endpoints, `PersonalizedScheduleTest`, and interactive `DailyPlanPage.vue` schedule editor.
- [x] **A04 Priority Task Manager**: `tasks` migration, `Task` model & `TaskPriority` enum, `TaskPolicy`, `StoreTaskRequest`/`UpdateTaskRequest`, `TaskService`, `TaskController`, `/planner/tasks` UI with date selector, priority filter, inline editing and completion toggling.
- [x] **A05 Task Notes**: `UpdateTaskNotesRequest`, `PUT|PATCH /api/v1/planner/tasks/{task}/notes`, and inline task notes editor/preview on `TasksPage.vue`.
- [x] **A06 Deadline Tracker**: timezone-aware `deadline_status` (`overdue`, `due_today`, `upcoming`, `completed`, `none`) in `TaskResource`, `GET /api/v1/planner/deadlines`, and `DeadlinesPage.vue` (`/planner/deadlines`) with rescheduling and quick completion.
- [x] **A07 Daily Time Tracker**: `time_entries` migration, `TimeEntry` model & `TimeEntryPolicy`, `StoreTimeEntryRequest`/`UpdateTimeEntryRequest`, `TimeEntryService`, `TimeEntryResource`, `TimeEntryController` with daily `meta.total_minutes`, `TimeTrackerTest`, and `TimeTrackerPage.vue` (`/planner/time-tracker`).
- [x] Updated navigation, lazy-loaded routes, `DashboardPage.vue` (7 of 21 available), and documentation (`features.md`, `api.md`, `architecture.md`, `tasks.md`, `README.md`).

## B01–B03 Time Tools — Completed

- [x] **B01 Alarm Clock**: `alarms` migration, `Alarm` model & `AlarmPolicy`, `AlarmService`, `AlarmController`, `AlarmResource`, `AlarmClockTest`, and `AlarmClockPage.vue` (`/time-tools/alarms`) with live timezone clock, weekday recurrence, and in-browser chime.
- [x] **B02 Pomodoro Timer**: `pomodoro_sessions` migration, `PomodoroSession` model & `PomodoroSessionPolicy`, `PomodoroService` (server-computed remaining time & daily focus totals), `PomodoroController`, `PomodoroSessionResource`, `PomodoroTimerTest`, and `PomodoroPage.vue` (`/time-tools/pomodoro`).
- [x] **B03 Scheduler**: `scheduled_events` migration, `ScheduledEvent` model & `ScheduledEventPolicy`, `ScheduledEventService`, `SchedulerController`, `ScheduledEventResource`, `SchedulerTest`, and `SchedulerPage.vue` (`/time-tools/scheduler`).
- [x] Updated lazy-loaded `/time-tools/*` routes, navigation, `DashboardPage.vue` (10 of 21 available), and documentation (`features.md`, `api.md`, `architecture.md`, `tasks.md`, `README.md`).

## C01–C03 Motivation — Completed

- [x] **C01 Daily Affirmations**: `daily_affirmations` migration, `DailyAffirmation` model & `DailyAffirmationPolicy`, `DailyAffirmationService`, `DailyAffirmationController`, `DailyAffirmationResource`, and `DailyAffirmationsPage.vue` (`/motivation/affirmations`).
- [x] **C02 Dynamic Affirmations**: `dynamic_affirmations` migration, `DynamicAffirmation` model & `DynamicAffirmationPolicy`, `DynamicAffirmationService` (time-of-day + context adaptive generator & custom affirmations), `DynamicAffirmationController`, `DynamicAffirmationResource`, and `DynamicAffirmationsPage.vue` (`/motivation/dynamic`).
- [x] **C03 Daily Quotes**: `daily_quotes` migration, `DailyQuote` model & `DailyQuotePolicy`, `DailyQuoteService`, `DailyQuoteController`, `DailyQuoteResource`, and `DailyQuotesPage.vue` (`/motivation/quotes`).
- [x] Added `MotivationTest` feature tests, lazy-loaded `/motivation/*` routes, navigation item, `DashboardPage.vue` updates (13 of 21 available), and documentation updates.

## D01–D04 Finance — Completed

- [x] **D01 Income Source Management**: `income_sources` migration (`2026_12_14_030000_create_income_sources_table.php`), `IncomeSource` model, strict private `IncomeSourcePolicy` (denying admin read and write access), `StoreIncomeSourceRequest`/`UpdateIncomeSourceRequest`, `IncomeSourceService`, `IncomeSourceResource`, `IncomeSourceController`, and `IncomeSourcesPage.vue` (`/finance/income`).
- [x] **D02 Custom Income Details**: `IncomeDetailsRules`, `UpdateIncomeDetailsRequest`, `PUT|PATCH /api/v1/finance/income-sources/{incomeSource}/details` (`payer_name`, `payment_method`, `pay_day`, `tax_rate`, `notes`, `custom_fields`), and `IncomeDetailsPage.vue` (`/finance/details`).
- [x] **D03 Automatic Income Projection**: timezone-aware `IncomeProjectionService` and `GET /api/v1/finance/income-projection` computing monthly/annual gross & net run-rates, multi-currency summaries, start/end date windowing, scheduled `one_time` payouts, and 1–12 month timeline, plus `IncomeProjectionsPage.vue` (`/finance/projections`).
- [x] **D04 Manual Expense Tracker**: `expenses` migration (`2026_12_14_030100_create_expenses_table.php`), `Expense` model, strict private `ExpensePolicy`, `StoreExpenseRequest`/`UpdateExpenseRequest`, `ExpenseService`, `ExpenseResource`, `ExpenseController` (`meta.totals_by_currency`, `meta.category_totals`), and `ExpenseTrackerPage.vue` (`/finance/expenses`).
- [x] Added `FinanceTest` feature & privacy tests, lazy-loaded `/finance/*` routes, navigation item, `DashboardPage.vue` updates (17 of 21 available), and documentation updates (`features.md`, `api.md`, `architecture.md`, `tasks.md`, `README.md`, `AGENTS.md`).

## E01–E04 Personal Well-being — Completed

- [x] **E01 Daily Mood Tracker**: `mood_entries` migration (`2026_12_14_040000_create_mood_entries_table.php`), `MoodEntry` model, strict private `MoodEntryPolicy`, `StoreMoodEntryRequest`/`UpdateMoodEntryRequest`, `MoodEntryService`, `MoodEntryResource`, `MoodEntryController` (`meta.average_score`, `meta.mood_counts`, `meta.latest_mood`), and `MoodTrackerPage.vue` (`/well-being/mood`).
- [x] **E02 Mood Notes**: `UpdateMoodNotesRequest`, `PUT|PATCH /api/v1/well-being/mood-entries/{moodEntry}/notes`, and `MoodNotesPage.vue` (`/well-being/notes`).
- [x] **E03 Adaptive Mood Questions**: `backend/config/wellbeing.php`, `mood_reflections` migration (`2026_12_14_040100_create_mood_reflections_table.php`), `MoodReflection` model, strict private `MoodReflectionPolicy`, `AdaptiveMoodQuestionService`, `AdaptiveQuestionController`, `MoodReflectionResource`, and `AdaptiveQuestionsPage.vue` (`/well-being/questions`).
- [x] **E04 Scheduled Check-ins**: `wellbeing_check_ins` migration (`2026_12_14_040200_create_wellbeing_check_ins_table.php`), `WellBeingCheckIn` model, strict private `WellBeingCheckInPolicy`, `WellBeingCheckInService`, `WellBeingCheckInResource`, `WellBeingCheckInController`, and `CheckInsPage.vue` (`/well-being/check-ins`).
- [x] Added `WellBeingTest` feature & privacy tests, lazy-loaded `/well-being/*` routes, navigation item, `DashboardPage.vue` updates (21 of 21 available), and documentation updates (`features.md`, `api.md`, `architecture.md`, `tasks.md`, `README.md`, `AGENTS.md`).

## WhtNBlck UI Implementation — Completed

- [x] **Color System & Theme Engine**: centralized WhtNBlck CSS custom properties (`#F7F7F7`/`#FFFFFF`/`#171717` Light default; `#111111`/`#1C1C1C`/`#FFFFFF` Dark mode; semantic success/warning/error tokens) in `frontend/src/assets/css/app.css` and `useThemeStore` (`frontend/src/shared/stores/theme.ts`) supporting Light, Dark, and System themes plus Comfortable/Compact density.
- [x] **Responsive Shell & Shared Components**: persistent desktop left sidebar (`DesktopNav.vue`), tablet/mobile collapsible drawer + mobile bottom navigation (`MobileNav.vue`, `AppLayout.vue`), `WnbLogo.vue`, `NavIcon.vue`, `PageHeader.vue`, `StatCard.vue`, `StatusBadge.vue`, `BaseModal.vue`, and updated `BaseButton.vue`, `BaseInput.vue`, `AppState.vue`, `LoginPage.vue`, `RegisterPage.vue`, `OnboardingPage.vue`, `NotFoundPage.vue`.
- [x] **User Pages (01–10)**: updated `DashboardPage.vue` (01), `DailyPlanPage.vue` + `PlannerTabs.vue` (02), `TasksPage.vue` with Task Details & A05 notes panel (03), `CalendarPage.vue` backed by `schedulerService` + `taskService.deadlines()` (04), `PomodoroPage.vue` with circular ring & task checklist (05), `MotivationTabs.vue` + `TimeTrackerPage.vue` (06), `FinanceTabs.vue` (07), `WellBeingTabs.vue` + `moodOptions.ts` (08), `StatisticsPage.vue` aggregating live user metrics (09), and `SettingsPage.vue` with profile & theme switcher (10).
- [x] **Admin Portal Pages (11–16)**: added `AdminOverviewPage.vue` (live `/api/v1/health` latency + privacy boundary overview), `AdminUsersPage.vue`, `AdminActivityReportsPage.vue`, `AdminUserReportsPage.vue`, `AdminAuditLogsPage.vue`, and `AdminSettingsPage.vue` under `/admin/*` with `requiresAdmin` route guards and zero mock data or admin CRUD on personal user records.

## `dp_` Table Prefix Repair — Completed

- [x] Added guarded `2026_12_14_025000_add_dp_prefix_to_legacy_tables.php` migration that renames legacy unprefixed tables (`users`, `daily_plans`, ...) and their foreign keys to `dp_*`; no-op on a fresh database.
- [x] Ran `php artisan migrate` against local MySQL `daily_planner`: renamed 11 legacy tables, recreated 10 FKs, and created the 5 pending Finance/WellBeing tables. Existing user/plan/task/time data preserved.
- [x] Documented the prefix mismatch in `docs/debugs.md`.

## Verification Results

| Check | Result |
| --- | --- |
| `backend php artisan test` | 67 passed, 599 assertions (SQLite `:memory:`) |
| `backend vendor\bin\pint --test` | Passed |
| `frontend npm run typecheck` | Passed |
| `frontend npm run build` | Passed; 219 modules transformed, lazy chunks emitted for all User (01–10) and Admin (11–16) pages |
| `backend php artisan migrate:status` | All migrations `Ran` against local MySQL `daily_planner` (including the `dp_` prefix repair); existing user account preserved |

## Incomplete / Known Items

- [ ] **Pint security advisory**: installed Pint 1.30.4 is affected by GHSA-x3fj-vxgr-g763 (dev-only). The patched 1.32.2 requires PHP 8.3; the local runtime is PHP 8.2.12. Upgrade when PHP is 8.3+ or when a PHP 8.2-compatible fix is released.
- [ ] Admin seed was not executed because no local `ADMIN_EMAIL` / `ADMIN_PASSWORD` were configured. Set them locally and run `php artisan db:seed` if an admin account is needed.
- [ ] No post-onboarding settings page exists to change a display name or timezone. A01 is intentionally one-time; editing it later requires an approved profile-settings scope.
- [ ] No browser-based end-to-end or visual regression test was run; PHPUnit feature tests, Pint, TypeScript typecheck and Vite production build verified.
- [ ] Reserved modules (`Users`, `Tasks`, `Projects`, `Calendar`, `Notifications`, `Reports`) contain no business features. Notification/email integration still requires an approved service contract.
- [ ] No commit was created (not requested); the repository was initialized but has no commits on `main`.

## Next Phase (Not Started)

Feature work must be approved per ID before implementation:

- [x] A01 Onboarding
- [x] A02 Automatic Daily Planner
- [x] A03–A07 Daily Planning
- [x] B01–B03 Time Tools
- [x] C01–C03 Motivation
- [x] D01–D04 Finance (private; server-side authorization enforced)
- [x] E01–E04 Personal Well-being (private; server-side authorization enforced)
