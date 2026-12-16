---
name: hms-feature-vertical
description: >
  Scaffold or extend a complete vertical feature slice in MediCore Hospital
  (Migration, Model, Policy, FormRequest, Service, Controller, MediCore-tokenized
  Blade UI, and Feature Test). Trigger when the user says "build the [module]
  feature", "add [hospital workflow]", or "scaffold HMS vertical slice".
---

# HMS Vertical Feature Slice Skill

## When to Ask vs. Infer
- **Infer automatically:** `DESIGN.md` color/spacing/radius tokens, `AuditObserver` registration, `EnsureRole` middleware, `BDT` decimal precision (`DECIMAL(12,2)`), and PHPUnit feature test location.
- **Ask the user first:** Any new user role, changes to billing/discount ceilings, new external API calls, or deviations from `docs/04-spec-driven-development.md`.

## Numbered Execution Workflow
1. **Verify Spec Alignment:** Check `docs/04-spec-driven-development.md` for exact table columns, status enums, and role permissions.
2. **Database & Model:** Create a timestamped InnoDB migration with explicit foreign keys and `down()` rollback; create Eloquent `Model` with `$fillable`, `$casts`, and relationships; register `AuditObserver`.
3. **Authorization & Validation:** Create a `ModelPolicy` enforcing role + ownership (IDOR prevention) and a `FormRequest` validating every input.
4. **Domain Service:** Implement business logic and `DB::transaction()` inside `app/Services/<Domain>Service.php`. Never put business logic in Controllers or Blade.
5. **Controller & Routes:** Add thin controller methods in `app/Http/Controllers/<Role>/` and register routes under `auth` + `role:<role>` middleware in `routes/web.php`.
6. **MediCore Blade UI:** Build views using `x-mc.*` components and ONLY `DESIGN.md` tokens (`#EFF0FE`, `#1A1A1A`, `#9089F0`, etc., pinned border radii, 4px spacing grid). Include `default`, `hover`, `focus-visible`, `disabled`, `loading`, `error`, and `empty` states, plus `.no-print` on interactive chrome.
7. **Verification:** Write a PHPUnit Feature test in `tests/Feature/` covering happy path, validation failure, and unauthorized IDOR `403`, then run `./vendor/bin/pint --test && npm run build && php artisan test`.

## Definition of Done
- Migration runs forward and rolls back cleanly.
- Zero hardcoded colors/radii outside `DESIGN.md` tokens.
- Unauthorized cross-user access returns `403`.
- All Pint lint checks, Vite asset builds, and PHPUnit tests pass.
