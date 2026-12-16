# Ultra Plan Mode: End-to-End Architecture & Execution Blueprint

**Task:** Architect and deliver MediCore Hospital (AI Hospital Management System v1) from a blank repository to a production-ready, free-tier hosted undergraduate thesis application.  
**Constraints:**  
- **Timeline & Team:** Solo developer, undergraduate BSc thesis scope.  
- **Budget:** `$0 / month` (100% free tier: Render Docker Web Service, Free MySQL 8.0, Groq Free API tier, optional free SMTP).  
- **Stack:** Laravel 11+ (PHP 8.2+), Blade, Tailwind CSS, Vanilla JS (ES6+), MySQL 8.0+ (InnoDB).  
- **No-Go Zones:** No paid third-party SaaS, no SPA rewrite (Blade monolith only), no hardcoded secrets, no raw PHI sent to external LLMs, no unapproved edits to Auth/Billing/Migration files once locked.

---

## 1. Repository File Inventory (Blank Repo -> Target v1 State)

Because the repository begins blank (`0` application files), the target v1 structure comprises:
- `AI.md` & `docs/*.md` — Authoritative project governance, specs, and design briefs.
- `Dockerfile`, `.dockerignore`, `docker/nginx.conf`, `render.yaml` — Zero-cost Render container deployment config.
- `composer.json` & `package.json` — Laravel 11, Laravel Pint, Tailwind CSS 3, Vite 5, Playwright.
- `database/migrations/*` (19 migrations) & `database/seeders/*` — Complete normalized InnoDB schema + thesis demo seeders.
- `app/Models/*` (19 models) & `app/Policies/*` (6 policies) — Domain entities + strict IDOR authorization.
- `app/Services/*` (6 domain services) — `SerialBookingService`, `QueueService`, `WalkInClaimService`, `InpatientBillingService`, `InvoiceService`, `GroqCopilotService`.
- `app/Http/Controllers/*` & `app/Http/Requests/*` — Role-segregated HTTP controllers and validation rules.
- `resources/views/*` & `resources/css/*` & `resources/js/*` — MediCore tokenized Blade UI + 80mm/A4 print views + slide-over AI drawer.
- `tests/Feature/*`, `tests/Unit/*`, `tests/e2e/*` — PHPUnit & Playwright verification suites.

---

## 2. Current Behavior vs. Target Behavior

| Domain | Current State (Blank Repo) | Target v1 Behavior |
| :--- | :--- | :--- |
| **Authentication & Roles** | None | Session-based email/password auth with 5 roles (`public`, `patient`, `doctor`, `receptionist`, `admin`), active-status check, and walk-in `claim_code` linking. |
| **Scheduling & Serials** | None | Doctors manage multiple shifts/day from dashboard; bookings lock `doctor_shift_counters` via `FOR UPDATE` to issue collision-free sequential serials. |
| **OPD Queue & Clinical** | None | Unified queue merging online + walk-in patients; reception vitals with red-flag rules; doctor SOAP notes + allergy/history view. |
| **IPD & Multi-Currency Billing** | None | Atomic bed lock/transfer/discharge with 12:00 PM noon cutoff; itemized `BDT` invoices with multi-currency display conversion + 80mm & A4 print. |
| **AI Copilot** | None | Context-aware slide-over chat drawer powered by Groq (`llama-3.3-70b-versatile` / `8b-instant`) with PHI scrubbing and zero-blocking fallback. |

---

## 3. Architectural Approaches & Tradeoff Analysis

### Approach A: Pure Laravel Blade Monolith + Service Layer + Pessimistic InnoDB Locking (Selected)
- **Complexity:** Low–Moderate (single codebase, server-rendered Blade, modular Vanilla JS).
- **Risk:** Low (no CORS/JWT token sync bugs; fits Render free container memory limits ~512MB RAM cleanly).
- **Blast Radius:** Isolated per Service class (`SerialBookingService`, `GroqCopilotService`, etc.).

### Approach B: Laravel REST API + Separate React SPA + Redis Queue Workers
- **Complexity:** High (two deployments, JWT/Sanctum auth sync, requires paid/extra Redis instance for background workers).
- **Risk:** High on free tier (512MB RAM container + separate frontend build increases cold-start latency and violates user's Blade + Vanilla JS choice).
- **Blast Radius:** Cross-repo contract drift.

### Approach C: Laravel + Livewire + Alpine.js
- **Complexity:** Moderate (adds Livewire hydration round-trips on every UI click).
- **Risk:** Moderate (higher server CPU/RAM per interaction on Render's free 0.1 CPU instance; deviates from explicit Vanilla JS blueprint).
- **Blast Radius:** Tight coupling between UI state and server payloads.

### Selected Approach Justification (3 Lines)
**Approach A** directly honors the user's Laravel Blade + Tailwind + Vanilla JS stack and `DESIGN.md` token system while fitting comfortably inside Render's 512MB free-tier container without needing Redis. Concentrating business logic into 6 pure PHP Service classes with InnoDB `lockForUpdate()` guarantees ACID serial/bed safety and trivial PHPUnit testability. Synchronous HTTP calls to Groq LPU (`< 2s` latency) with a 5-second timeout eliminate background queue worker overhead.

---

## 4. Verifiable Micro-Steps

1. **Bootstrap & Design Tokens:** Init Laravel 11 + Tailwind configured with exact `DESIGN.md` tokens (`npm run build` succeeds).
2. **Database Schema & Seeders:** Create 19 InnoDB migrations + seeders (`php artisan migrate:fresh --seed` exits `0`).
3. **Auth, Roles & Walk-In Claim:** Implement login/register, `EnsureRole` middleware, Policies, and `WalkInClaimService` (Feature tests pass).
4. **Multi-Shift & Atomic Serial Engine:** Build doctor shift CRUD + `SerialBookingService` + 2-hour cancellation rule (Concurrency & boundary tests pass).
5. **Unified Queue, Vitals & Consultations:** Build reception walk-in/check-in + doctor queue/SOAP workflow (Feature tests pass).
6. **IPD Bed Lifecycle & Multi-Currency Billing + Print:** Build `InpatientBillingService`, `InvoiceService`, and 80mm/A4 print templates (Noon-cutoff & currency unit tests pass).
7. **Groq Slide-Over AI Copilot:** Build `GroqCopilotService` (PHI scrubber + fallback) + slide-over drawer UI (Mocked Groq HTTP tests pass).
8. **Security Hardening, E2E & Render Docker Packaging:** Run Pint, security audit, Playwright E2E suite, and Docker build check.

---

## 5. Risks & Exact Rollback Procedures

| Risk | Mitigation | Exact Rollback |
| :--- | :--- | :--- |
| **Groq Free Tier `429` Rate Limit during thesis demo** | Cache repeated public queries (`5 min`), throttle per user (`15 req/min`), auto-fallback from `70b` to `8b-instant`, then graceful static fallback. | Toggle `GROQ_ENABLED=false` in `.env` to disable external API calls instantly while keeping deterministic triage active. |
| **Render Free Web Service Cold Start (`~30-50s`)** | Lightweight Alpine/Debian PHP 8.2 + Nginx Docker image with `opcache` enabled and cached config/routes. | Redeploy previous working Docker image tag via Render dashboard rollback button. |
| **IPD Noon-Cutoff or Multi-Currency Rounding Bug** | Isolate math in `InpatientBillingService` & `InvoiceService` with `bcmath` and comprehensive unit tests. | `git revert <commit_sha>` on the billing service commit and re-run `php artisan test --filter=Billing`. |

---

## 6. Mandatory Explicit Sign-Off Gates

Before modifying or finalizing files in any of the following sensitive zones, explicit user confirmation is required:
- **`[AUTH]`** `app/Http/Middleware/EnsureRole.php`, `app/Policies/*`, `app/Services/WalkInClaimService.php`
- **`[PAYMENTS / BILLING]`** `app/Services/InpatientBillingService.php`, `app/Services/InvoiceService.php`
- **`[MIGRATIONS / PROD DATA]`** `database/migrations/*`, `render.yaml`, `Dockerfile`, production `.env` variables

**Execution Gate:** Stop after completing all 15 documentation files and await explicit `Approved` before generating implementation prompts or writing code.
