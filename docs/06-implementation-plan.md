# Implementation Plan: Ordered Build Sequence

**Rule:** Execute one numbered step at a time. The application must compile, boot, and pass checks after **every single step**. Riskiest architectural unknowns (atomic serial concurrency, multi-currency billing math, Groq PHI scrubbing, Render Docker packaging) are front-loaded.

---

### Step 1: Repository Scaffold, Tailwind `DESIGN.md` Tokens & Render Docker Setup `[Size: M]`
- **Flags:** New dependencies (`laravel/laravel`, `tailwindcss`, `laravel/pint`); creates `Dockerfile`, `docker/nginx.conf`, `render.yaml`.
- **Files Touched:** `composer.json`, `package.json`, `tailwind.config.js`, `resources/css/app.css`, `resources/css/print.css`, `Dockerfile`, `docker/nginx.conf`, `render.yaml`, `.env.example`.
- **Changes:** Initialize Laravel 11 skeleton; configure Tailwind custom colors/fonts/spacing/radii/shadows strictly from `DESIGN.md`; create multi-stage PHP 8.2-FPM + Nginx + Node Vite build `Dockerfile` for Render Free Web Service.
- **Verification:** `npm run build && ./vendor/bin/pint --test && php artisan about` exits `0`.

### Step 2: Normalized 19-Table InnoDB Schema & Reference Seeders `[Size: L]`
- **Flags:** Database migrations (`19` migration files).
- **Files Touched:** `database/migrations/2026_01_01_000001_*.php` through `000019_*.php`, `app/Models/*.php`, `database/seeders/*`.
- **Changes:** Create all 19 normalized InnoDB tables with foreign keys, composite unique indexes, and decimal currency columns; build Eloquent models; seed default Admin, sample Departments, Doctors with multi-shifts, Wards/Beds, and Currencies (`BDT` primary + `USD`, `EUR`, `INR`).
- **Verification:** `php artisan migrate:fresh --seed` exits `0` and seeds expected counts.

### Step 3: Authentication, Role RBAC, Policies & Walk-In Account Claiming `[Size: M]`
- **Flags:** Touches `[AUTH]` — requires sign-off per `docs/03-ultra-plan-mode.md`.
- **Files Touched:** `app/Http/Controllers/Auth/*`, `app/Http/Middleware/EnsureRole.php`, `app/Http/Middleware/EnsureActiveUser.php`, `app/Policies/*`, `app/Observers/AuditObserver.php`, `app/Services/WalkInClaimService.php`, `resources/views/auth/*`.
- **Changes:** Implement login, patient self-registration with optional walk-in `patient_code` + `claim_code` merge, role-based dashboard redirects, IDOR Policies, and `AuditObserver`.
- **Verification:** `php artisan test --filter=AuthAndWalkInClaimTest` passes (happy path + mismatched claim code + IDOR `403` check).

### Step 4: Public Directory, Doctor Multi-Shift CRUD & Atomic Serial Booking Engine `[Size: L]`
- **Flags:** Core concurrency risk (`DB::transaction()` + `lockForUpdate()`).
- **Files Touched:** `app/Services/SerialBookingService.php`, `app/Http/Controllers/Public/DirectoryController.php`, `app/Http/Controllers/Doctor/ShiftController.php`, `app/Http/Controllers/Patient/AppointmentController.php`, `resources/views/public/*`, `resources/views/doctor/shifts/*`, `resources/views/patient/*`, `resources/js/modules/directory-filter.js`, `resources/js/modules/slot-checker.js`.
- **Changes:** Build public searchable directory; doctor multi-shift schedule editor; atomic serial allocator; patient booking & `>= 2h` cancellation rule.
- **Verification:** `php artisan test --filter=SerialBookingConcurrencyTest` passes (proves zero duplicate serials and proper capacity reopening on valid cancellation).

### Step 5: Unified OPD Queue, Reception Vitals & Doctor Consultation Workflow `[Size: L]`
- **Files Touched:** `app/Services/QueueService.php`, `app/Http/Controllers/Receptionist/QueueController.php`, `app/Http/Controllers/Doctor/ConsultationController.php`, `resources/views/receptionist/*`, `resources/views/doctor/consultations/*`.
- **Changes:** Build walk-in registration (generating 80mm thermal slip + `claim_code`), arrival vitals intake with deterministic red-flag thresholds, unified live queue (call/skip/`no_show`), and doctor SOAP consultation view.
- **Verification:** `php artisan test --filter=OpdQueueAndConsultationTest` passes.

### Step 6: IPD Bed Lifecycle, Multi-Currency Billing & 80mm/A4 Print Layouts `[Size: L]`
- **Flags:** Touches `[PAYMENTS / BILLING]` — requires sign-off per `docs/03-ultra-plan-mode.md`.
- **Files Touched:** `app/Services/InpatientBillingService.php`, `app/Services/InvoiceService.php`, `app/Http/Controllers/Receptionist/BedController.php`, `app/Http/Controllers/Receptionist/InvoiceController.php`, `resources/views/receptionist/beds/*`, `resources/views/receptionist/invoices/*`, `resources/views/layouts/print-80mm.blade.php`, `resources/views/layouts/print-a4.blade.php`, `resources/js/modules/bed-board.js`, `resources/js/modules/invoice-calc.js`.
- **Changes:** Implement atomic bed admit/transfer/discharge with 12:00 PM noon cutoff; itemized `BDT` invoice engine with multi-currency display conversion, discount cap validation, payment state machine, and 80mm/A4 print views.
- **Verification:** `php artisan test --filter=InpatientAndBillingTest` passes (noon cutoff, ward transfer split stays, multi-currency math, paid-invoice immutability).

### Step 7: Role-Aware Slide-Over Groq AI Copilot & Thesis Telemetry `[Size: M]`
- **Files Touched:** `app/Services/GroqCopilotService.php`, `app/Http/Controllers/Ai/CopilotController.php`, `resources/views/components/mc/ai-drawer.blade.php`, `resources/js/modules/ai-drawer.js`, `config/services.php`.
- **Changes:** Implement PHI de-identifier, Groq API HTTP client (`llama-3.3-70b-versatile` + `llama-3.1-8b-instant` fallback), rate limiting, `ai_interactions` logging, and global slide-over drawer UI with "Insert Draft" integration.
- **Verification:** `php artisan test --filter=GroqCopilotTest` passes using `Http::fake()` (verifies zero PII/PHI in outbound payload, draft insertion, and graceful `429`/timeout fallback).

### Step 8: Admin Console, Security Audit, Playwright E2E & Dead-Code Pass `[Size: M]`
- **Files Touched:** `app/Http/Controllers/Admin/*`, `resources/views/admin/*`, `tests/e2e/*.spec.ts`, `.github/workflows/ci.yml`.
- **Changes:** Complete Admin management screens (staff, departments, currencies, audit logs); run security checklist, dead-code cleanup, and end-to-end Playwright suite.
- **Verification:** `./vendor/bin/pint --test && php artisan test && npx playwright test` all pass with `0` errors.
