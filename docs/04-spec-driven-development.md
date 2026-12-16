# Spec-Driven Development: Functional, API & Data Specification

**Status:** Authoritative Source of Truth for MediCore Hospital v1  
**Rule:** Implement strictly according to this specification. Any required deviation must update this spec first before code changes proceed.

---

## 1. Behavior Specifications (Given / When / Then)

### Feature A: Walk-In Registration & Online Account Claiming
- **Happy Path (Walk-In Creation):**
  - *Given* a Receptionist is authenticated and on `/receptionist/patients/create`,
  - *When* they submit `full_name`, `phone`, `date_of_birth`, and `gender` (with `email` left blank),
  - *Then* the system creates a `patients` record with `user_id = null`, sequential `patient_code` (`PAT-2026-00001`), and a 6-character uppercase `claim_code` (stored hashed + displayed once on the 80mm thermal slip).
- **Happy Path (Online Account Claim):**
  - *Given* a walk-in patient exists with `patient_code = PAT-2026-00001`, `phone = 01711000000`, `date_of_birth = 1995-05-10`, and `claim_code = K9X2M4`,
  - *When* a visitor registers at `/register` providing matching `patient_code`, `claim_code`, `phone`, and `date_of_birth`,
  - *Then* a `users` row (`role = patient`) is created and linked to that existing `patients.id` row, preserving all historical vitals, consultations, and invoices.
- **Failure State (Mismatched Claim Details):**
  - *Given* an invalid `claim_code` or mismatched `phone`/`date_of_birth`,
  - *When* registration is submitted,
  - *Then* the transaction rolls back (`422 Unprocessable Entity`), creates no `users` row, and displays `"The provided Patient Code, Claim Code, Phone, or Date of Birth did not match our records."`

### Feature B: Multi-Shift Management & Atomic Serial Booking
- **Happy Path (Doctor Multi-Shift Setup):**
  - *Given* an authenticated Doctor on `/doctor/shifts`,
  - *When* they create two shifts on Monday (`Morning: 09:00–13:00, limit: 25` and `Evening: 17:00–21:00, limit: 20`),
  - *Then* two active `doctor_shifts` rows are saved and exposed independently in the public doctor directory and booking selector.
- **Happy Path (Atomic Serial Allocation):**
  - *Given* `doctor_shift_counters` for `(doctor_id=3, doctor_shift_id=5, shift_date=2026-12-10)` has `patient_limit=25`, `last_issued_serial=4`, `active_bookings_count=4`,
  - *When* a Patient or Receptionist books that shift/date,
  - *Then* inside `DB::transaction()` with `lockForUpdate()`, `last_issued_serial` becomes `5`, `active_bookings_count` becomes `5`, and `appointments.serial_number = 5` is committed.
- **Edge Case (Cancellation >= 2 Hours Before Shift):**
  - *Given* an appointment with `status = booked` for a shift starting at `17:00`,
  - *When* the Patient clicks Cancel at `14:30` (`2.5 hours` prior),
  - *Then* `appointments.status` becomes `cancelled`, `active_bookings_count` decrements (`5 -> 4`), and `last_issued_serial` remains `5` so the next new booking receives `#06` without colliding with existing `#05`.
- **Failure State (Cancellation < 2 Hours Before Shift or Full Capacity):**
  - *Given* `now()` is `15:15` for a `17:00` shift,
  - *When* Patient submits `POST /patient/appointments/{id}/cancel`,
  - *Then* Policy denies with `403/422` (`"Cancellations are only permitted at least 2 hours before the shift starts."`).

### Feature C: Unified Queue, Vitals & Doctor Consultation
- **Happy Path:**
  - *Given* online (`#01`, `#03`) and walk-in (`#02`) appointments exist for a shift,
  - *When* Receptionist checks in `#02` with vitals (`BP 145/95`, `Temp 38.2°C`, `Pulse 96`),
  - *Then* `patient_vitals` is saved with `triage_level = urgent`, and `#02` appears as `checked_in` in the Doctor's unified queue sorted by `queue_order`.
- **Edge Case (Patient Absent / Skip vs. No-Show):**
  - *Given* `#02` is next in queue but absent from the waiting area,
  - *When* Doctor clicks **Skip**,
  - *Then* `appointments.queue_order` updates to `MAX(queue_order) + 1` while `serial_number` stays `#02`. If skipped again or marked absent, Doctor marks `status = no_show`.

### Feature D: IPD Bed Lifecycle & Multi-Currency Billing
- **Happy Path (Admission, Noon Cutoff & Multi-Currency Invoice):**
  - *Given* Bed `ICU-02` (`daily_rate_bdt = 8000.00`) is `available`,
  - *When* Receptionist admits a patient on `2026-12-08 10:00` and discharges on `2026-12-09 14:00`,
  - *Then* `billed_days = 2` (crosses `12:00 PM` noon on Dec 8 and Dec 9), `bed_total_bdt = 16000.00`. If currency `USD` (`rate = 0.0084`) is chosen at checkout, invoice stores `total_bdt = 16000.00`, `currency_code = USD`, `exchange_rate_snapshot = 0.0084`, and displays `$134.40 USD (৳16,000.00 BDT)`.

### Feature E: Slide-Over Groq AI Copilot
- **Happy Path:**
  - *Given* an authenticated Doctor viewing Patient `PAT-2026-00001`'s consultation screen,
  - *When* the Doctor opens the slide-over AI drawer and clicks **"Draft SOAP Note"**,
  - *Then* `GroqCopilotService` strips all PII/PHI identifiers, sends anonymized vitals + allergies + chief complaint to Groq (`llama-3.3-70b-versatile`), logs telemetry to `ai_interactions`, and renders a structured draft with an **"Insert into Consultation Form"** button.
- **Failure State (Groq Timeout / `429`):**
  - *Given* Groq API fails or exceeds `5s` timeout,
  - *When* any user sends a prompt in the slide-over drawer,
  - *Then* backend catches the exception, logs status `fallback`, returns HTTP `200` with `fallback: true` and a helpful deterministic/template message so the UI never crashes.

---

## 2. Internal & JSON/AJAX API Contracts

| Endpoint | Method | Auth / Role | Request Payload | Success Response (`200` / `201`) | Error Shapes |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `/api/doctors/search` | `GET` | Public | `?q=&department_id=&day=&currency=BDT` | `{ "data": [ { "id", "name", "department", "fee_bdt", "fee_converted", "currency", "shifts": [...] } ] }` | `422` validation error |
| `/api/shifts/{shift}/availability` | `GET` | Authenticated | `?date=YYYY-MM-DD` | `{ "date", "limit": 25, "booked": 12, "remaining": 13, "next_serial": 13, "status": "open" }` | `404` shift not found |
| `/patient/appointments` | `POST` | `patient` | `{ "doctor_id", "doctor_shift_id", "appointment_date", "reason_for_visit" }` | Redirect `/patient/appointments/{id}` + flash serial `#05` | `409` shift full; `422` duplicate booking |
| `/receptionist/appointments/{id}/check-in` | `POST` | `receptionist` | `{ "bp_systolic", "bp_diastolic", "pulse_bpm", "temperature_c", "spo2_percent", "weight_kg" }` | Redirect back + `{ "triage_level": "urgent", "flags": [...] }` | `422` invalid vital bounds |
| `/receptionist/invoices/{id}/payments` | `POST` | `receptionist` | `{ "amount_bdt", "payment_method", "currency_code", "reference_no" }` | Redirect `/invoices/{id}/print?format=80mm` | `403` invoice already paid; `422` overpayment |
| `/ai/copilot/chat` | `POST` | Auth (`patient`, `doctor`, `receptionist`, `admin`) or Public (rate-limited) | `{ "context_type": "triage\|soap\|billing\|department\|patient_explain", "entity_id": 12, "message": "..." }` | `{ "reply": "...", "structured_draft": {...}\|null, "model": "llama-3.3-70b-versatile", "fallback": false, "disclaimer": "..." }` | `429` rate limit exceeded; `422` empty prompt |

---

## 3. Complete Database Schema (19 InnoDB Tables)

1. **`users`**: `id`, `name`, `email` (unique), `password`, `role` (`admin|doctor|receptionist|patient`), `is_active` (bool, default `true`), `email_verified_at`, `remember_token`, `timestamps`.
2. **`departments`**: `id`, `name` (unique), `slug` (unique), `description`, `icon`, `is_active`, `timestamps`.
3. **`doctors`**: `id`, `user_id` (FK `users`, unique), `department_id` (FK `departments`), `qualification`, `specialization`, `registration_no` (unique), `consultation_fee_bdt` (`DECIMAL(10,2)`), `bio`, `is_available`, `timestamps`.
4. **`doctor_shifts`**: `id`, `doctor_id` (FK `doctors`), `day_of_week` (`0..6`), `shift_name`, `start_time` (`TIME`), `end_time` (`TIME`), `default_patient_limit` (`UNSIGNED SMALLINT`), `is_active`, `timestamps`.
5. **`doctor_shift_counters`**: `id`, `doctor_id` (FK `doctors`), `doctor_shift_id` (FK `doctor_shifts`), `shift_date` (`DATE`), `patient_limit` (`UNSIGNED SMALLINT`), `last_issued_serial` (`UNSIGNED SMALLINT`, default `0`), `active_bookings_count` (`UNSIGNED SMALLINT`, default `0`), `status` (`open|closed|cancelled`), `timestamps`. *Unique index:* `(doctor_id, doctor_shift_id, shift_date)`.
6. **`patients`**: `id`, `user_id` (nullable FK `users`, unique), `patient_code` (unique `PAT-YYYY-NNNNN`), `claim_code_hash` (nullable string), `full_name`, `phone` (indexed), `date_of_birth` (`DATE`), `gender` (`male|female|other`), `blood_group` (nullable), `address` (nullable), `emergency_contact` (nullable), `allergies_text` (nullable), `chronic_conditions_text` (nullable), `timestamps`.
7. **`appointments`**: `id`, `patient_id` (FK `patients`), `doctor_id` (FK `doctors`), `doctor_shift_id` (FK `doctor_shifts`), `shift_counter_id` (FK `doctor_shift_counters`), `appointment_date` (`DATE`), `serial_number` (`UNSIGNED SMALLINT`), `queue_order` (`UNSIGNED INT`), `booking_source` (`online|walk_in`), `status` (`booked|checked_in|in_consultation|completed|cancelled|no_show`), `reason_for_visit` (nullable), `checked_in_at` (nullable), `completed_at` (nullable), `cancelled_at` (nullable), `timestamps`. *Unique index:* `(shift_counter_id, serial_number)`.
8. **`patient_vitals`**: `id`, `appointment_id` (FK `appointments`, unique), `patient_id` (FK `patients`), `recorded_by` (FK `users`), `bp_systolic` (nullable), `bp_diastolic` (nullable), `pulse_bpm` (nullable), `temperature_c` (`DECIMAL(4,1)` nullable), `spo2_percent` (nullable), `weight_kg` (`DECIMAL(5,2)` nullable), `triage_level` (`normal|urgent|critical`), `red_flags_json` (`JSON` nullable), `timestamps`.
9. **`consultations`**: `id`, `appointment_id` (FK `appointments`, unique), `doctor_id` (FK `doctors`), `patient_id` (FK `patients`), `chief_complaint` (`TEXT`), `history_of_illness` (`TEXT` nullable), `examination_findings` (`TEXT` nullable), `diagnosis` (`TEXT`), `clinical_advice` (`TEXT` nullable), `follow_up_date` (`DATE` nullable), `ai_draft_used` (`BOOLEAN`, default `false`), `timestamps`.
10. **`wards`**: `id`, `name` (unique), `ward_type` (`general|semi_private|private_cabin|icu`), `daily_rate_bdt` (`DECIMAL(10,2)`), `floor_label`, `is_active`, `timestamps`.
11. **`beds`**: `id`, `ward_id` (FK `wards`), `bed_number`, `status` (`available|occupied|maintenance`), `current_admission_id` (nullable unsigned bigint), `timestamps`. *Unique index:* `(ward_id, bed_number)`.
12. **`admissions`**: `id`, `admission_code` (unique `ADM-YYYY-NNNNN`), `patient_id` (FK `patients`), `admitting_doctor_id` (FK `doctors`), `linked_appointment_id` (nullable FK `appointments`), `current_bed_id` (nullable FK `beds`), `admitted_at` (`DATETIME`), `discharged_at` (`DATETIME` nullable), `status` (`admitted|discharged`), `admission_reason` (`TEXT`), `discharge_summary` (`TEXT` nullable), `timestamps`.
13. **`ward_stays`**: `id`, `admission_id` (FK `admissions`), `ward_id` (FK `wards`), `bed_id` (FK `beds`), `started_at` (`DATETIME`), `ended_at` (`DATETIME` nullable), `daily_rate_bdt_snapshot` (`DECIMAL(10,2)`), `billed_days` (`UNSIGNED INT`, default `1`), `timestamps`.
14. **`currencies`**: `id`, `code` (unique `BDT`, `USD`, `EUR`, `INR`), `symbol`, `name`, `rate_from_bdt` (`DECIMAL(12,6)`), `is_primary` (`BOOLEAN`), `is_active` (`BOOLEAN`), `timestamps`.
15. **`invoices`**: `id`, `invoice_number` (unique `INV-YYYY-NNNNN`), `patient_id` (FK `patients`), `appointment_id` (nullable FK `appointments`), `admission_id` (nullable FK `admissions`), `created_by` (FK `users`), `subtotal_bdt` (`DECIMAL(12,2)`), `discount_bdt` (`DECIMAL(12,2)`, default `0.00`), `total_bdt` (`DECIMAL(12,2)`), `paid_bdt` (`DECIMAL(12,2)`, default `0.00`), `display_currency_code` (`CHAR(3)`, default `BDT`), `exchange_rate_snapshot` (`DECIMAL(12,6)`, default `1.000000`), `status` (`unpaid|partial|paid|void`), `timestamps`.
16. **`invoice_items`**: `id`, `invoice_id` (FK `invoices` cascade delete), `item_type` (`consultation|bed_stay|service`), `description`, `quantity` (`DECIMAL(8,2)`), `unit_price_bdt` (`DECIMAL(10,2)`), `line_total_bdt` (`DECIMAL(12,2)`), `timestamps`.
17. **`payments`**: `id`, `invoice_id` (FK `invoices`), `received_by` (FK `users`), `amount_bdt` (`DECIMAL(12,2)`), `paid_currency_code` (`CHAR(3)`), `paid_amount_foreign` (`DECIMAL(12,2)`), `payment_method` (`cash|card|mobile_banking|bank_transfer`), `reference_no` (nullable), `paid_at` (`DATETIME`), `timestamps`.
18. **`ai_interactions`**: `id`, `user_id` (nullable FK `users`), `role_context`, `feature_type`, `model_used`, `latency_ms` (`UNSIGNED INT`), `prompt_tokens` (`UNSIGNED INT` nullable), `completion_tokens` (`UNSIGNED INT` nullable), `was_fallback` (`BOOLEAN`), `accepted_by_user` (`BOOLEAN`, default `false`), `timestamps`.
19. **`audit_logs`**: `id`, `actor_user_id` (nullable FK `users`), `actor_role` (nullable), `action`, `auditable_type`, `auditable_id` (`UNSIGNED BIGINT`), `old_values` (`JSON` nullable), `new_values` (`JSON` nullable), `ip_address` (nullable), `created_at` (`TIMESTAMP`).

---

## 4. UI States & Acceptance Checklist

- **UI States Required Across Every Screen:**
  - `Loading`: Skeleton shimmer / button spinner (`disabled` attribute while submitting).
  - `Empty`: Purposeful illustration/icon + guidance CTA (e.g., *"No appointments scheduled for this shift yet"*).
  - `Error`: Inline field validation under inputs + dismissible alert banner with actionable recovery copy.
  - `Success`: Toast notification + updated state badge.
- **Line-by-Line Acceptance Checklist:**
  - [ ] All 5 roles authenticate and are strictly isolated by middleware and Model Policies.
  - [ ] Walk-in patient creation produces `PAT-YYYY-NNNNN` + `claim_code` and merges cleanly on self-registration.
  - [ ] Doctor can add/edit multiple shifts per day; concurrent booking test proves zero duplicate serials.
  - [ ] Cancellation `< 2 hours` before shift is rejected; `>= 2 hours` frees capacity without shifting existing serials.
  - [ ] Reception check-in triggers deterministic red-flag alerts + Groq slide-over triage summary.
  - [ ] IPD admit, transfer, and discharge compute noon-cutoff days accurately and lock/unlock beds atomically.
  - [ ] Invoices calculate `BDT` + foreign currency display and render cleanly on 80mm thermal and A4 print stylesheets.
