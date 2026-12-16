# Security Audit & Hardening Specification (`docs/09-find-security-gaps.md`)

**Focus Areas:** Authentication & Role RBAC, IDOR Prevention on Clinical/Billing Records, Payment Integrity, PHI De-Identification in Groq AI, and Free-Tier Infrastructure Hardening.

---

## 1. Threat Model & Adversarial Audit Checklist

1. **Secrets & Environment Exposure:**
   - Verify `.env` is listed in `.gitignore` and absent from `git log --all --full-history -- .env`.
   - Verify `GROQ_API_KEY` is referenced **only** in `config/services.php` and `app/Services/GroqCopilotService.php`—never in `resources/js/*` or Blade templates.
2. **Injection & XSS Prevention:**
   - Use Blade auto-escaped `{{ $variable }}` everywhere; **ban `{!! !!}`** on any user-submitted or Groq AI-generated text (render AI markdown/paragraphs via safe escaped line breaks or sanitized subset).
   - Use Eloquent parameterized bindings exclusively; ban raw string concatenation in `whereRaw()`.
3. **Authentication, Session & RBAC Hardening:**
   - Regenerate session ID on login (`$request->session()->regenerate()`) and invalidate on logout.
   - Apply `EnsureActiveUser` middleware on every authenticated route so an Admin deactivating a Doctor or Receptionist terminates their access immediately.
   - Hash `patients.claim_code_hash` with `Hash::make()` (verify via `Hash::check()`) so database read access cannot hijack unclaimed walk-in patient profiles.
4. **IDOR (Insecure Direct Object Reference) Prevention:**
   - Use non-sequential public codes (`PAT-2026-00001`, `INV-2026-00001`, `ADM-2026-00001`) in UI displays and enforce Laravel Model Policies on every route model binding:
     - `PatientPolicy`: Patient can view **only** their own profile; Receptionist/Doctor/Admin within scope.
     - `InvoicePolicy`: Patient can view/print **only** invoices where `invoice.patient_id === user.patient.id`.
     - `ConsultationPolicy`: Only the treating Doctor (or Doctor viewing patient clinical history) and the owning Patient (read-only) can access.
5. **Input Validation & Billing Tamper Protection:**
   - Every state-mutating route must use a dedicated `FormRequest` class with explicit rules (`numeric|min:0`, `in:cash,card,mobile_banking,bank_transfer`).
   - Enforce receptionist discount ceiling (`<= 10%` or `500 BDT`) inside `InvoiceService`—never trust client-side JS total calculations.
6. **Rate Limiting on Expensive / Sensitive Endpoints:**
   - `login` & `register`: `throttle:5,1` (5 attempts per minute per IP/email).
   - `ai.copilot.chat`: `throttle:15,1` for authenticated staff/patients, `throttle:5,1` for public visitors (protects Groq Free Tier RPM/TPM quota).
   - `patient.appointments.store`: `throttle:10,1` per user.
7. **PHI Privacy & Error/Log Redaction:**
   - Set `APP_DEBUG=false` in production (`render.yaml`).
   - Configure custom exception rendering so stack traces and SQL queries never leak to HTTP responses.
   - `GroqCopilotService` strips `full_name`, `email`, `phone`, `address`, and `patient_code` before sending context to Groq and never logs prompt text in `ai_interactions`.
8. **Dependency CVE Audit:**
   - Run `composer audit` and `npm audit --production` before every release milestone.

---

## 2. Severity Ranking & Remediation Tracking Format

When auditing code during implementation, log findings in this exact structure:

| Severity | Finding ID | File : Line | Vulnerability Class | Remediation Status / Effort |
| :--- | :--- | :--- | :--- | :--- |
| **Critical** | `SEC-01` | `app/Policies/InvoicePolicy.php:18` | Missing `patient_id` ownership check | Fix immediately (`15m`) |
| **High** | `SEC-02` | `app/Services/GroqCopilotService.php:42` | Patient name leaked in clinical prompt context | Fix immediately (`20m`) |
| **Medium** | `SEC-03` | `routes/web.php:64` | Missing rate limiter on `/ai/copilot/chat` | Fix before merge (`10m`) |
