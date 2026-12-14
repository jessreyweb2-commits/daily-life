# Daily Planner

Responsive daily life companion / planner with an independent Vue frontend and Laravel API backend.

**Current status:** technical foundation, **Group A — Daily Planning (A01–A07)**, **Group B — Time Tools (B01–B03)**, **Group C — Motivation (C01–C03)**, **Group D — Finance (D01–D04)**, and **Group E — Personal Well-being (E01–E04)** implemented.

## Architecture

```text
Daily Planner/
├── backend/          Laravel 12 API (modular monolith)
│   ├── app/
│   │   ├── Modules/  Auth, Planner, approved feature scaffolds, reserved modules
│   │   └── Shared/   shared services, traits, policies, helpers, health route
│   ├── database/
│   ├── routes/
│   ├── tests/
│   └── .env.example
│
├── frontend/         Vue 3 + TypeScript SPA (Vite)
│   ├── src/
│   │   ├── modules/  auth, dashboard, planner, approved feature scaffolds
│   │   ├── shared/   components, composables, layouts, types, constants, utils
│   │   ├── services/ centralized API client
│   │   ├── router/
│   │   ├── stores/   Pinia instance
│   │   └── assets/
│   ├── index.html
│   └── .env.example
│
├── docs/
├── debugs/
└── README.md
```

The frontend and backend are separate applications with separate dependencies and environment files. There is no Vite proxy and no SPA shell in Laravel; the Vue app calls the API directly.

## Stack

- Backend: Laravel 12 / PHP 8.2+ / MySQL or MariaDB / Sanctum
- Frontend: Vue 3 / TypeScript / Vite / Tailwind CSS v4 / Pinia / Vue Router / Axios
- API prefix: `/api/v1`
- Auth: Sanctum SPA cookie mode with credentialed CORS

## Requirements

- PHP 8.2+ with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`
- Composer 2
- Node.js 20+ and npm
- MySQL or MariaDB

Local setup used PHP 8.2.12 (XAMPP), Composer 2.8.10, Node 22.17.0, npm 11.4.2 and MariaDB 10.4.32.

> **Windows note:** PowerShell may block `npm.ps1`. Use `npm.cmd` or `cmd /c "npm ..."`.

## Backend Setup

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Create the database (XAMPP example):

```powershell
& "D:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS daily_planner CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Configure `backend/.env` (`DB_CONNECTION=mysql`, `DB_DATABASE=daily_planner`, credentials), then:

```powershell
php artisan migrate
```

Key backend environment values:

```dotenv
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173
CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173
SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173
SESSION_DOMAIN=null
```

Optional initial administrator (set `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` locally first; never commit credentials):

```powershell
php artisan db:seed
```

## Frontend Setup

```powershell
cd frontend
cmd /c "npm install"
Copy-Item .env.example .env
```

`frontend/.env` values:

```dotenv
VITE_APP_NAME="Daily Planner"
VITE_API_BASE_URL=http://localhost:8000/api/v1
VITE_CSRF_COOKIE_URL=http://localhost:8000/sanctum/csrf-cookie
```

Use `localhost` consistently for both applications. Mixing `localhost` and `127.0.0.1` changes the browser origin and breaks session cookies.

## Run

Two terminals:

```powershell
cd backend
php artisan serve
```

```powershell
cd frontend
cmd /c "npm run dev"
```

Open **http://localhost:5173**. The Laravel API runs at **http://localhost:8000/api/v1**.

The backend root (`http://localhost:8000/`) returns a small JSON service descriptor; it does not serve the SPA.

## Verification

Backend:

```powershell
cd backend
php artisan migrate:status
php artisan test
vendor\bin\pint --test
```

Frontend:

```powershell
cd frontend
cmd /c "npm run typecheck"
cmd /c "npm run build"
cmd /c "npm run preview"
```

Manual checks:

- `GET http://localhost:8000/api/v1/health` returns `{"status":"ok","api":"v1",...}`.
- `GET http://localhost:5173/` serves the Vite application shell.
- CORS preflight from `http://localhost:5173` allows credentials.
- Register or sign in from `/register` or `/login`.
- A new `user` completes the one-time `/onboarding` name and timezone setup before reaching the dashboard. Administrators bypass it.
- The dashboard shows the API connection state and marks A01–A07, B01–B03, C01–C03, D01–D04, and E01–E04 as available.
- A regular user can open `/planner/today` (A02/A03), `/planner/tasks` (A04/A05), `/planner/deadlines` (A06), `/planner/time-tracker` (A07), `/time-tools/alarms`, `/time-tools/pomodoro`, `/time-tools/scheduler` (B01–B03), `/motivation/affirmations`, `/motivation/dynamic`, `/motivation/quotes` (C01–C03), `/finance/income`, `/finance/details`, `/finance/projections`, `/finance/expenses` (D01–D04), and `/well-being/mood`, `/well-being/notes`, `/well-being/questions`, `/well-being/check-ins` (E01–E04).
- Opening `/planner/today` again does not duplicate the plan. A new local day produces a new plan. Administrators are blocked from personal planner generation and mutations.

## Documentation

- `docs/architecture.md` — modular monolith, module boundaries, auth/onboarding/daily-plan flow
- `docs/api.md` — API conventions and implemented endpoints
- `docs/features.md` — approved feature IDs and status
- `docs/rules.md` — development and module rules
- `docs/tasks.md` — completed work, verification and remaining tasks
- `docs/prompts.md` — AI-agent operating prompts
- `docs/debugs.md` — debugging procedures and known issues
- `debugs/backend.log`, `debugs/frontend.log` — captured dev-server output

## Roles and Privacy

- Roles: `admin`, `user`; registration always creates `user`.
- Admins may read personal records for verification/reporting but are denied create/update/delete by `OwnedResourcePolicy`.
- Finance and mood data are private; server-side ownership checks remain mandatory when those modules are implemented.
- All frontend route guards are UX only; Laravel enforces authentication and authorization.

## Production Notes

- Build the frontend with `npm run build`; deploy `frontend/dist` to a static host and rewrite unknown routes to `index.html` for Vue Router history mode.
- Set `VITE_API_BASE_URL` and `VITE_CSRF_COOKIE_URL` to the public API URLs at build time.
- Set backend `CORS_ALLOWED_ORIGINS` and `SANCTUM_STATEFUL_DOMAINS` to the deployed frontend host.
- Use HTTPS and review session/cookie settings before production deployment.
- Never commit `.env` files or credentials.
