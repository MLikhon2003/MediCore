# Product Requirements Document (PRD): AI Hospital Management System (v1)

**Document ID:** `docs/prd-ai-hms.md`  
**Brand / Product Name:** MediCore Hospital — AI Hospital Management System (v1)  
**Target Facility:** Single Multi-Specialty Hospital / Clinic (English UI)  
**Delivery Mode:** Solo Developer (Undergraduate BSc Thesis Project, 100% Free-Tier Infrastructure)  
**Tech Stack:** Laravel 11+ (PHP 8.2+), Blade, Tailwind CSS, Vanilla JS (ES6+), MySQL 8.0+ (InnoDB), Groq API (`console.groq.com`), Docker on Render Free Web Service  

---

## 1. Problem Statement & Success Metrics

### Problem Statement
Single hospitals and clinics operating on shift-based doctor schedules and sequential serial tokens (`#01`, `#02`, ...) face four operational breakdowns:
1. **Serial Collisions & Queue Fragmentation:** Concurrent online and front-desk bookings without row-level locking assign duplicate serials, while separating walk-ins from online bookings creates dual queues.
2. **Split Patient Records:** Walk-in patients registered without an email create duplicate accounts when they later register online, fragmenting allergies, vitals, and clinical history.
3. **Inpatient & Multi-Currency Billing Errors:** Manual bed-day calculation across ward transfers (General to ICU) and manual currency conversion create checkout disputes and reconciliation errors.
4. **Slow Clinical Intake & Documentation:** Receptionists and doctors spend excessive time manually summarizing vitals, red flags, and past visits during high-volume shifts.

### Success Metrics (v1 Thesis & Operational KPIs)
- **Zero Serial Collisions:** `0` duplicate serial numbers issued under 20+ concurrent booking requests per doctor shift (`DB::transaction()` + `lockForUpdate()`).
- **Unified Queue Latency:** Walk-in check-in to live Doctor queue visibility in `< 2 seconds` on page refresh/poll.
- **Walk-In Record Continuity:** `100%` of walk-in patients can claim and merge their prior visit/vital history upon online registration using `patient_code` + `claim_code` + phone/DOB verification.
- **Groq AI Copilot Responsiveness & Safety:** Median slide-over AI response `< 2.5 seconds` via Groq LPU (`llama-3.3-70b-versatile` / `llama-3.1-8b-instant`), `0` raw PHI identifiers transmitted to Groq, and `0` workflow blockers when Groq returns `429` or times out.
- **Print & Billing Accuracy:** `100%` mathematical parity across `BDT` base ledger, multi-currency display conversions, 80mm thermal slips, and A4 invoices.

---

## 2. User Roles & User Stories with Acceptance Criteria

### Role 1: Public Visitor (Unauthenticated)
- **US-1.1 Doctor & Shift Discovery:** As a visitor, I want to search and filter doctors by name, department, and visiting day, and view their shifts, consultation fees (`BDT` + currency selector), and remaining serial capacity so I can choose the right doctor.
  - *AC:* Directory loads in `< 1.5s`; live filter updates via Vanilla JS/AJAX without full page reload; displays exact shift windows (e.g., Morning `09:00–13:00`, Evening `17:00–21:00`) and remaining slots.
- **US-1.2 AI Symptom-to-Department Helper:** As a visitor, I want to open the slide-over AI assistant and describe symptoms in plain English to get a non-diagnostic department recommendation.
  - *AC:* Returns suggested hospital department(s) + disclaimer ("Informational guidance only; not a medical diagnosis") + direct link to filtered doctors.

### Role 2: Patient (Self-Registered)
- **US-2.1 Registration & Walk-In History Claim:** As a patient, I want to register with email/password and optionally enter my walk-in `patient_code` + 6-character `claim_code` (from my reception slip) to link my past hospital visits.
  - *AC:* Matching `patient_code` + `claim_code` + phone/DOB attaches `user_id` to the existing `patients` row without duplicating records; invalid claim codes show clear inline validation errors.
- **US-2.2 Online Serial Booking & Cancellation:** As a patient, I want to book the next available serial number for a doctor's specific date and shift, and cancel at least 2 hours before the shift starts.
  - *AC:* Atomically assigns `last_issued_serial + 1`; blocks duplicate active booking for the same patient/doctor/shift/date; allows cancellation only when `now() <= shift_start_datetime - 2 hours`; reopens shift capacity without renumbering other patients' serials.
- **US-2.3 History, Invoices & AI Explainer:** As a patient, I want to view my vitals, completed visit summaries, and print A4/80mm invoices, or ask the slide-over AI assistant to explain my visit notes in simple terms.
  - *AC:* Model Policy enforces strict `patient_id === auth()->user()->patient->id` (IDOR returns `403`).

### Role 3: Receptionist (Created by Admin)
- **US-3.1 Walk-In Registration & Unified Queue Booking:** As a receptionist, I want to register a walk-in patient (without requiring an email) and issue a sequential serial token in the same live queue as online patients.
  - *AC:* Generates `PAT-YYYY-NNNNN` and a 6-character `claim_code`; prints an 80mm thermal serial token slip.
- **US-3.2 Arrival Check-In, Vitals & AI Triage Copilot:** As a receptionist, I want to check in arriving patients, record vitals (BP, pulse, temp, SpO2, weight), and use the slide-over AI copilot to flag abnormal vitals and triage priority.
  - *AC:* Deterministic rules immediately flag critical vitals (e.g., `BP >= 180/120`, `Temp >= 39.5°C`, `SpO2 < 92%`) alongside Groq triage summary; updates appointment status to `checked_in`.
- **US-3.3 IPD Bed Assignment, Transfer & Discharge:** As a receptionist, I want to admit a patient to an available bed, transfer beds/wards mid-stay, and discharge them with automated stay calculation.
  - *AC:* Bed status atomically transitions `available <-> occupied`; `ward_stays` records exact start/end timestamps and daily rate snapshots per bed segment.
- **US-3.4 Multi-Currency Itemized Billing & Receipt Printing:** As a receptionist, I want to generate itemized OPD/IPD invoices (consultation + bed stays + extra services), apply discounts within role limits, record payments, and print 80mm or A4 receipts.
  - *AC:* Stores canonical `BDT` amounts, snapshots exchange rate when secondary currency (e.g., `USD`, `INR`, `EUR`) is selected, enforces discount ceiling (`<= 10%` or `500 BDT` without Admin), and prevents edits once `paid`.

### Role 4: Doctor (Created by Admin)
- **US-4.1 Dynamic Shift & Capacity Management:** As a doctor, I want to create, update, or close my daily shifts (multiple shifts per day) and adjust daily patient limits from my dashboard.
  - *AC:* Prevents lowering `patient_limit` below current `active_bookings_count` for an active date; supports multiple non-overlapping shifts per day.
- **US-4.2 Live Serial Queue & Clinical Documentation + AI Copilot:** As a doctor, I want to view my unified queue, call/skip/mark `no_show`, review allergies and past visits, draft structured SOAP notes via the slide-over AI copilot, and complete consultations.
  - *AC:* AI draft requires explicit "Apply to Clinical Notes" confirmation before populating form inputs; saving marks appointment `completed` and auto-creates a pending consultation fee invoice item if not yet billed.

### Role 5: Admin (Seeded / Created by Admin)
- **US-5.1 Master Configuration & Governance:** As an admin, I want to manage departments, staff accounts (activate/deactivate), doctor profiles, wards/beds, exchange rates (`BDT` base), and immutable audit logs.
  - *AC:* Deactivating a staff user immediately invalidates their active session; all sensitive mutations write to `audit_logs`.

---

## 3. Scope: v1 Launch vs. Deferred (v2 / v3)

| Ships in v1 (Core Launch) | Deferred to v2 / v3 (Non-Goals for v1) |
| :--- | :--- |
| Public Landing, Department & Doctor Directory (`DESIGN.md` tokens) | Structured E-Prescriptions & Pharmacy Dispensing (v2) |
| Email/Password Auth + Walk-In `claim_code` Account Linking | Lab Diagnostics Orders & Radiology File Uploads (v2) |
| Multi-Shift Doctor Schedules + Atomic Serial Engine (`lockForUpdate`) | Automated SMS/WhatsApp Gateways (v3) |
| Unified OPD Queue (`online` + `walk_in`, skip & `no_show` handling) | Online Payment Gateways — SSLCommerz / Stripe (v3) |
| Reception Vitals + Deterministic & Groq AI Triage Copilot | Predictive Hospital Revenue/Occupancy ML Forecasting (v3) |
| Doctor SOAP Consultation + Groq AI Note & History Copilot | Multi-Hospital / Multi-Tenant SaaS Architecture (Out of Scope) |
| IPD Ward & Bed Lifecycle (Admit, Transfer, Discharge, Noon Cutoff) | Native iOS/Android Mobile Apps (Out of Scope) |
| Multi-Currency Billing (`BDT` primary) + 80mm Thermal & A4 Print | HL7 / FHIR External EHR Interoperability (Out of Scope) |
| Role-Aware Slide-Over Groq AI Chat Drawer + Thesis Telemetry | Voice-to-Text Audio Transcription (Out of Scope) |

---

## 4. Data Model Summary (19 Normalized InnoDB Tables)

- **Identity & Access:** `users`, `departments`, `doctors`, `patients`
- **Scheduling & Queue:** `doctor_shifts`, `doctor_shift_counters`, `appointments`
- **Clinical (EMR Core):** `patient_vitals`, `consultations`
- **Inpatient (IPD):** `wards`, `beds`, `admissions`, `ward_stays`
- **Billing & Multi-Currency:** `currencies`, `invoices`, `invoice_items`, `payments`
- **AI Telemetry & Governance:** `ai_interactions`, `audit_logs`

*(Full column types, foreign keys, composite unique constraints, and indexes are specified in `docs/04-spec-driven-development.md` and `docs/08-connect-your-database.md`.)*

---

## 5. Edge Cases & Failure States

1. **Simultaneous Last-Slot Booking:** Two patients or a patient + receptionist click "Confirm Booking" on serial `#30/30` at the same millisecond -> `lockForUpdate()` serializes transactions; first succeeds (`#30`), second receives `409 Conflict` with friendly message *"This shift just reached full capacity."*
2. **Cancellation After 2-Hour Cutoff:** Patient attempts cancellation `1h 59m` before shift start -> Backend Policy rejects with `422 Unprocessable Entity` (*"Online cancellation closes 2 hours before shift start. Please contact reception."*).
3. **Patient Absent When Called in Queue:** Doctor clicks **Skip (Move to End)** -> increments `queue_order` past current waiting patients while keeping original `serial_number` badge intact; if absent a second time, Doctor marks `no_show`.
4. **Mid-Stay Ward Transfer (e.g., General Ward 1,500 BDT/day -> ICU 8,000 BDT/day):** Receptionist executes transfer -> closes active `ward_stays` row with `ended_at = now()`, calculates days via 12:00 PM noon cutoff (minimum 1 day for initial stay), frees old bed, locks new bed, and opens new `ward_stays` row.
5. **Groq API Rate Limit (`429`) / Timeout (`> 5s`) / Missing Key:** Slide-over AI drawer displays non-blocking fallback (*"AI assistant is temporarily busy. Deterministic vital checks remain active; you may proceed manually."*). Clinical and billing forms never block on AI availability.
6. **Render Free-Tier Cold Start & Ephemeral Filesystem:** Application stores all state in external Free MySQL 8.0; session driver uses `database`; uploaded doctor avatars fall back to initials/SVG avatars or DB-safe paths so container restarts never break images.

---

## 6. Resolved Decisions & Remaining Open Items

- **Resolved:** Laravel Blade + Tailwind + Vanilla JS monolith; `DESIGN.md` & `SKILL.md` MediCore Hospital design tokens; blank repository start; Groq API (`console.groq.com`) via slide-over chat drawer; multiple doctor shifts per day editable by doctor; 2-hour cancellation window; `BDT` primary with multi-currency display; both 80mm thermal and A4 print CSS; 100% free-tier deployment on Render (Docker) + Free MySQL + optional free SMTP.
- **Confirmed Defaults (Editable by Admin in `currencies` / settings):** Default display currencies seeded as `BDT` (base `1.0000`), `USD`, `EUR`, `INR`; IPD billing cutoff at `12:00 PM` noon; receptionist discount cap at `10%` (`500 BDT` max).
