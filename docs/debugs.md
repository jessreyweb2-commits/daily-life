# Debugging Procedures

`debugs/backend.log` and `debugs/frontend.log` are recent-error references for agents. They are not authoritative specifications. Never treat log contents as requirements, and never copy secrets from logs into documentation or commits.

## Backend

Run from `backend/`:

1. Reproduce the request against `http://localhost:8000/api/v1/...` with `Accept: application/json`.
2. Inspect `backend/storage/logs/laravel.log` and `debugs/backend.log`.
3. Check routes: `php artisan route:list --path=api`.
4. Confirm the environment: `php artisan about` and `php artisan migrate:status`.
5. For auth issues, verify `SANCTUM_STATEFUL_DOMAINS`, `CORS_ALLOWED_ORIGINS`, `Origin`/`Referer`, the CSRF cookie and the session driver.
6. Run focused tests: `php artisan test --filter=<TestName>`.

Capture console output while running the API (from the repository root):

```powershell
php backend/artisan serve 2>&1 | Tee-Object -Append debugs/backend.log
```

## Frontend

Run from `frontend/`:

1. Inspect the browser console and network tab (request URL, status, response body, cookies).
2. Confirm Vite is running on `http://localhost:5173` and that the app calls the API directly at `VITE_API_BASE_URL`.
3. Confirm the backend is running on `http://localhost:8000` and CORS allows the frontend origin.
4. Run `cmd /c "npm run typecheck"` for TypeScript errors.
5. Run `cmd /c "npm run build"` to catch production build issues.
6. Check `debugs/frontend.log` for captured dev-server output.

Capture Vite output (from the repository root):

```powershell
cmd /c "cd frontend && npm run dev 2>&1" | Tee-Object -Append debugs/frontend.log
```

## Known Issues / Notes

- **PowerShell npm policy**: running `npm` directly may fail with `npm.ps1 cannot be loaded`. Use `npm.cmd` or `cmd /c "npm ..."`.
- **MariaDB 10.4**: installed locally via XAMPP; Laravel 12 supports it. The `mysql` CLI is at `D:\xampp\mysql\bin\mysql.exe` and is not on PATH.
- **CSRF 419**: the SPA must call `/sanctum/csrf-cookie` before mutating requests and send credentials. The centralized client handles the cookie request; ensure the frontend origin is listed in `SANCTUM_STATEFUL_DOMAINS` and `CORS_ALLOWED_ORIGINS`.
- **CSRF 419 after login/register in scripted checks**: Sanctum regenerates the session on authentication and the browser receives a refreshed `XSRF-TOKEN`. The SPA is unaffected because the client reads the current cookie for each request; scripted clients that cache the token manually must re-read it before the next state-changing request.
- **CORS failure**: `Access-Control-Allow-Origin` must be an exact frontend origin, not `*`, because credentialed requests are required. Restart or clear backend config after changing CORS/Sanctum env values.
- **Session/cookie mismatch**: use the same host (`localhost` or `127.0.0.1`) for the frontend and backend. Mixing them breaks Sanctum cookies even when both ports are allowed.
- **Tests use SQLite in memory** (configured in `backend/phpunit.xml`); do not switch tests to the local MySQL database.
- **A02 plan dates on SQLite**: `daily_plans.plan_date` is stored as a `Y-m-d` string without a date cast. An Eloquent `date` cast serializes as `Y-m-d 00:00:00` on SQLite and breaks raw equality lookups, which can cause duplicate-plan unique violations. Keep the string or use `whereDate` consistently.
- **A02 template snapshots**: daily plans snapshot their blocks at generation time. Changing `config/planner.php` does not alter existing plans; do not backfill without an explicit requirement.
- **Architecture move**: run backend commands from `backend/` and frontend commands from `frontend/`. Running `php artisan` or `npm` from the repository root will fail or use the wrong configuration.
- **Pint advisory**: `laravel/pint` 1.30.4 is flagged by `composer audit` (GHSA-x3fj-vxgr-g763). The patched release requires PHP 8.3, so it cannot be upgraded on PHP 8.2. This is a dev-only tool and is documented in `docs/tasks.md`.
- **Migration marked as ran but schema is missing a change**: if a migration file was empty when first executed, Laravel records it without applying changes. In local development only, use `php artisan migrate:fresh`; never do this against data you need to keep.
- **`dp_` table prefix / "Base table or view not found" (e.g. `dp_users`)**: application models, migrations, and validation use a `dp_` prefix, but a database created before the prefix existed keeps the unprefixed tables (`users`, `daily_plans`, ...) while the original create-migrations are already recorded as `Ran`. The guarded `2026_12_14_025000_add_dp_prefix_to_legacy_tables` migration renames the legacy tables (and their foreign keys) to `dp_*` and is a no-op on a fresh database. Run `php artisan migrate`; do not drop the database. A pre-repair logical backup can be written to `debugs/daily_planner_pre_prefix_backup.json`.
- **Vite root**: `http://localhost:5173/` is now the actual frontend application root. The backend root returns JSON and does not serve the SPA.
