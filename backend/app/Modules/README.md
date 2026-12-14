# Backend Modules

Business modules live in `backend/app/Modules/`. Cross-cutting infrastructure lives in `backend/app/Shared/`.

| Module | Scope | Status |
| --- | --- | --- |
| `Auth` | Register, login, logout, me | Implemented |
| `Planner` | A01–A07 Daily Planning | A01 onboarding and A02 automatic daily plan implemented; A03–A07 planned |
| `TimeTools` | B01–B03 Time Tools | Scaffold only |
| `Motivation` | C01–C03 Motivation | Scaffold only |
| `Finance` | D01–D04 Finance | Scaffold only |
| `WellBeing` | E01–E04 Personal Well-being | Scaffold only |
| `Users` | Reserved target module | Not implemented |
| `Tasks` | Reserved target module | Not implemented |
| `Projects` | Reserved target module | Not implemented |
| `Calendar` | Reserved target module | Not implemented |
| `Notifications` | Reserved integration module | Not implemented; contract required |
| `Reports` | Reserved admin reporting module | Not implemented |

`App\Models\User` remains Laravel's core user model because `config/auth.php`, Sanctum and the framework rely on it. The reserved `Users` module is for future user-administration behavior, not the core model.

## Module Layout

```
<Module>/
├── Controllers/
├── Requests/
├── Services/
├── Models/
├── Resources/
├── Policies/
├── Providers/          optional
└── Routes/api.php
```

- Module routes are discovered by `backend/routes/api.php` under `/api/v1`.
- Module service providers are registered by `App\Providers\ModuleServiceProvider`.
- Personal models must use `App\Shared\Traits\BelongsToUser` and policies must extend `App\Shared\Policies\OwnedResourcePolicy`.
- Modules may depend on another module only through its public service/resource contract, not by reaching into internal implementation.
- Backend tests remain in `backend/tests/` so Laravel's standard PHPUnit discovery keeps working.
