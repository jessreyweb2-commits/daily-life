# Development Rules

1. Inspect before modifying. Preserve working configuration unless a change is required and approved.
2. Do not invent requirements. Only the IDs in `features.md` are in scope.
3. Do not implement deferred features or add unapproved functionality.
4. Do not expose secrets. `backend/.env` and `frontend/.env` are local only; commit only `.env.example` files with empty credentials.
5. Avoid unnecessary dependencies. Justify additions before installing.
6. No premature microservices. Keep one Laravel backend and one Vue frontend.
7. Keep changes minimal and reviewable.
8. Do not silently replace tools, versions or configuration.
9. Ask before major architectural changes (framework upgrade, auth model change, API version replacement, new infrastructure).
10. Keep documentation current when behavior or setup changes.

## Application Boundaries

- `backend/` is the only application that accesses the database.
- `frontend/` is an independent SPA; it talks to Laravel only through REST APIs.
- The backend does not serve the SPA shell. Unknown backend routes return JSON.
- Do not add a Vite proxy in normal development. Use `VITE_API_BASE_URL` and credentialed CORS.
- Keep backend and frontend dependencies and environment files separate.
- Use `localhost` consistently for both local applications; mixing hosts breaks Sanctum cookies.

## Backend Rules

- Business rules, validation, authorization and ownership checks belong to Laravel.
- Controllers delegate to services and return API Resources.
- Validation always uses Form Requests.
- Business modules live in `backend/app/Modules/<Module>/`.
- Shared infrastructure lives in `backend/app/Shared/`.
- Personal data models must use `App\Shared\Traits\BelongsToUser` and a policy extending `App\Shared\Policies\OwnedResourcePolicy`.
- Scope every personal query by `user_id`; do not rely on UI filtering.
- Admins are read-only for personal planner records. Never grant admin CRUD on private finance or mood data.
- New endpoints go under `/api/v1`; module routes are auto-discovered from `app/Modules/*/Routes/api.php`.
- Cross-module calls must go through public services or contracts, not internal controllers/models.
- Tests remain in `backend/tests/` and are required for authentication, authorization and ownership behavior.
- Onboarding completion is server-authoritative. Only the authenticated user may complete it; administrators bypass personal onboarding and must not manage another user's setup.
- A02 daily plans are generated server-side for the authenticated user's local date. Clients must not supply the plan date, owner or template blocks, and administrators cannot generate personal plans.
- Validate timezones server-side and store IANA names. Never trust client-provided user IDs or roles.

## Frontend Rules

- No HTTP calls inside Vue components. Use a module service -> `frontend/src/services/apiClient.ts`.
- Feature code lives in `frontend/src/modules/<module>/`; reusable code lives in `frontend/src/shared/`.
- Keep types in `frontend/src/shared/types` or a module's `types` folder.
- Feature routes must be lazy-loaded in `frontend/src/router/index.ts`.
- One responsive implementation for all screen sizes.
- Reuse `shared/components`, `shared/composables`, `shared/layouts` and shared constants before adding new primitives.
- Do not duplicate desktop/mobile business logic.
- Onboarding state comes from the auth store; the router may redirect for UX, but the backend remains authoritative.
- Avoid loading every feature at startup; keep dashboard and feature data route-driven.

## Tooling Commands

Windows PowerShell blocks `npm.ps1`; use `npm.cmd` or `cmd /c "npm ..."`.

Backend (from `backend/`):

```powershell
composer install
php artisan migrate
php artisan test
vendor\bin\pint
```

Frontend (from `frontend/`):

```powershell
cmd /c "npm install"
cmd /c "npm run typecheck"
cmd /c "npm run build"
cmd /c "npm run dev"
```

Backend tests use SQLite in memory (see `backend/phpunit.xml`) and never touch the local MySQL database.

## Change Checklist

- [ ] Scope matches an approved feature ID or approved architecture task.
- [ ] Backend validation and authorization included.
- [ ] Personal data scoped to the owner.
- [ ] Cross-module dependencies use public contracts.
- [ ] Frontend uses the centralized API client and module services.
- [ ] Feature routes are lazy-loaded.
- [ ] Responsive behavior verified.
- [ ] Backend tests, Pint, frontend typecheck and build pass.
- [ ] Documentation updated.
