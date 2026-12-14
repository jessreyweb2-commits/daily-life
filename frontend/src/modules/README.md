# Frontend Modules

Feature modules live in `frontend/src/modules/`. Reusable UI, layouts, types and helpers live in `frontend/src/shared/`.

| Module | Scope | Status |
| --- | --- | --- |
| `auth` | Login, registration, auth store | Implemented |
| `dashboard` | Post-login dashboard and API status | Implemented |
| `planner` | A01–A07 Daily Planning | A01 onboarding and A02 automatic daily plan implemented |
| `time-tools` | B01–B03 Time Tools | Scaffold only |
| `motivation` | C01–C03 Motivation | Scaffold only |
| `finance` | D01–D04 Finance | Scaffold only |
| `wellbeing` | E01–E04 Personal Well-being | Scaffold only |
| `users` | Reserved target module | Not implemented |
| `tasks` | Reserved target module | Not implemented |
| `projects` | Reserved target module | Not implemented |
| `calendar` | Reserved target module | Not implemented |
| `notifications` | Reserved integration module | Not implemented |
| `reports` | Reserved reporting module | Not implemented |

## Module Layout

```
<module>/
├── components/
├── composables/
├── services/       API calls using @/services/apiClient
├── stores/         Pinia stores for shared feature state
├── types/          Feature-specific interfaces
└── views/          Route-level pages
```

Rules:

- Routes are lazy-loaded through `frontend/src/router/index.ts`.
- Components must never call axios directly; use a feature service.
- Reuse `frontend/src/shared/components`, `shared/composables`, `shared/layouts` and `shared/types`.
- Do not implement a feature before its scope is approved.
