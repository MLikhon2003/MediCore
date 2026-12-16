# MediCore Hospital — AI Hospital Management System (v1)

MediCore Hospital is a full-stack Laravel 12 + Blade + Tailwind CSS + MySQL hospital management system combining a 12-section patient-facing website, sequential serial appointment booking, unified OPD/walk-in reception workflows, IPD bed & ward transfer billing, role-based clinical portals, dual thermal (80mm) & A4 print layouts, and a context-aware Groq AI Copilot drawer.

**Repository:** [https://github.com/MLikhon2003/MediCore](https://github.com/MLikhon2003/MediCore)  
**Author:** [MLikhon2003](https://github.com/MLikhon2003) (`mondallikhon242@gmail.com`)

## Core Architecture & Stack

- **Backend:** Laravel 12 (`PHP 8.4+`), MVC + Service Layer (`SerialBookingService`, `WalkInClaimService`, `QueueService`, `InpatientBillingService`, `InvoiceService`, `GroqCopilotService`), FormRequests, Policies, and `AuditObserver`
- **Database:** MySQL 8.0+ (InnoDB) with `lockForUpdate()` serial concurrency guards and `bcmath` canonical BDT financial ledger
- **Frontend:** Laravel Blade (`resources/views/`), Tailwind CSS (`DESIGN.md` token system), and modular Vanilla JS (`resources/js/modules/`)
- **AI Assistant:** Groq REST API with automatic PII/PHI scrubbing, primary/fallback model switching, and Admin-managed encrypted key configuration (`/admin/dashboard`)

## Key Capabilities

1. **12-Section Public Landing Page (`/`) & Doctor Directory (`/doctors`):**
   - Interactive department showcase, doctor search/filter by department/visiting day/currency (`BDT`, `USD`, `EUR`, `INR`), multi-shift schedules, and atomic sequential serial booking.
2. **Authentication & Walk-In Record Claiming (`/login`, `/register`):**
   - Throttled auth, active-user enforcement, and self-registration merge for walk-in hospital slips via `patient_code` (`PAT-YYYY-NNNNN`) + 6-character `claim_code`.
3. **4 Role Portals:**
   - **Patient (`/patient/*`):** Active serial tracker, 2-hour online cancellation cutoff, vitals/consultation history, and invoice receipts.
   - **Receptionist (`/receptionist/*`):** Unified OPD + walk-in queue, arrival check-in vitals with red-flag clinical alerts, IPD bed board (General, Semi-Private, Private Cabin, ICU) with 12:00 PM noon cutoff & ward transfer billing, and multi-currency invoice desk (discount capped at `min(10% subtotal, 500 BDT)`).
   - **Doctor (`/doctor/*`):** Live ordered serial queue (Call Next / Skip keeping serial badge / No-Show), SOAP consultation workspace with AI draft insertion, and shift capacity management.
   - **Admin (`/admin/*`):** Department/staff/doctor/ward/currency governance, immutable audit logs, AI telemetry, and encrypted Groq API key & model settings.
4. **Dual Print Layouts (`/invoices/{id}/print?format=80mm` & `?format=a4`):**
   - Isolated `@media print` stylesheets for 80mm thermal slips and A4 invoices.

## Local Setup

```bash
git clone https://github.com/MLikhon2003/MediCore.git
cd MediCore

composer install
npm install
cp .env.example .env
php artisan key:generate
```

Configure your MySQL connection (`DB_DATABASE=ai_hms`) and optional `GROQ_API_KEY` in `.env`, then run:

```bash
php artisan migrate --seed
npm run build
php artisan serve
```

## Verification Checks

```bash
php vendor/bin/pint --test
npm run build
php artisan test
```

## Render Free-Tier Docker Deployment

This repository includes `Dockerfile`, `docker/nginx.conf`, `docker/entrypoint.sh`, and `render.yaml` for Docker web service deployment on Render:
- Multi-stage build (`node:20-alpine` assets + `php:8.4-fpm-alpine` + Nginx + Supervisor + OPcache).
- Automatic `config:cache`, `route:cache`, `view:cache`, `php artisan migrate --force`, and first-boot seeding when `users` is empty.
- Configure `APP_KEY`, `APP_URL`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, and optional `GROQ_API_KEY` (or manage the Groq key in `/admin/dashboard`) via Render environment variables.

## Vercel Serverless PHP Deployment

This repository also includes `vercel.json`, `api/index.php`, and `.vercelignore` for Vercel (`vercel-php@0.8.0` on PHP 8.4):
- Builds Vite CSS/JS into `public/build`, serves static assets via Vercel CDN (`outputDirectory: "public"`), and routes Laravel requests through `api/index.php` with writable `/tmp` cache paths.
- Configure `APP_KEY`, `APP_URL`, and external SSL-enabled MySQL credentials (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) plus optional `GROQ_API_KEY` in Vercel Project Settings -> Environment Variables, and run `php artisan migrate --seed` against your cloud MySQL instance.

## License

Released under the [MIT License](https://opensource.org/licenses/MIT). Copyright &copy; MLikhon2003.
