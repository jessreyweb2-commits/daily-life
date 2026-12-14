# AI Agent Prompts and Usage

## Purpose

These instructions keep AI-assisted work aligned with the approved scope and architecture. Agents must inspect the repository before changing anything.

## Standard Agent Prompt

```
You are working on the Daily Planner app (Laravel 12 backend + Vue 3 frontend, TypeScript, Tailwind v4, MySQL).
Read docs/rules.md, docs/architecture.md, docs/api.md and docs/features.md first.
Inspect the existing code before editing. Do not change versions or tools without justification.
Only implement the approved feature ID I provide. Keep Laravel responsible for validation,
authorization and ownership. Use the module service -> centralized API client pattern on the
frontend. Add tests for authorization and ownership. Do not commit unless asked.
```

## Feature Implementation Prompt

```
Implement feature <ID> (<name>) from docs/features.md.
1. Inspect existing modules and conventions in backend/app/Modules and frontend/src/modules.
2. Propose the smallest plan that fits the modular monolith and feature-based frontend.
3. Backend: add module route, Form Requests, service, model/migration, API Resource,
   policy extending OwnedResourcePolicy, and tests.
4. Frontend: add module service, Pinia store if shared state is needed, lazy-loaded view/components,
   typed models, loading/empty/success/error states, responsive layout.
5. Run from backend/: php artisan test and vendor\bin\pint.
   Run from frontend/: npm run typecheck and npm run build.
Do not implement adjacent features or admin CRUD on personal records.
```

## Debugging Prompt

```
Read debugs/backend.log and debugs/frontend.log (debugging references only, not specifications).
Reproduce the issue, inspect routes, middleware, API payloads and the browser console.
Fix the smallest root cause. Verify with the relevant tests and document any new known issue in
docs/debugs.md. Do not weaken authorization checks to make a test pass.
```

## Review Prompt

```
Review this change against docs/rules.md. Verify:
- approved scope only;
- server-side validation and ownership checks;
- admin read-only enforcement on personal records;
- no direct HTTP calls in components;
- responsive behavior;
- tests, Pint, typecheck and build pass.
Report concrete file:line issues.
```

## Operating Rules for Agents

- Preserve existing working configuration.
- Never commit `.env` or credentials.
- Use `npm.cmd` on Windows (PowerShell may block `npm.ps1`).
- Do not modify the database schema without a migration.
- Do not implement unapproved feature IDs; A01 and A02 are complete and other approved features require approval.
- Record incomplete work and blockers in `docs/tasks.md`.
