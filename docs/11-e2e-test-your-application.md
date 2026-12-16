# End-to-End Testing Specification (`docs/11-e2e-test-your-application.md`)

**Framework:** Playwright (`@playwright/test`) paired with Laravel (`php artisan serve --env=testing`)  
**CI Pipeline:** GitHub Actions (headless Chromium) | Local Debugging: `npx playwright test --headed`  
**Artifacts:** Screenshots, videos, and traces captured **on failure only** (`retain-on-failure`).

---

## 1. Testing Principles

- **Money & Critical Clinical Paths First:** Prioritize serial booking concurrency, walk-in account claiming, check-in vitals, consultation completion, IPD bed billing, and multi-currency receipt printing.
- **Accessible Selectors Only:** Query elements via `getByRole()`, `getByLabel()`, and `getByText()`—never brittle CSS classes or XPath chains.
- **Zero Shared State:** Each Playwright spec resets/seeds its own isolated test state via a protected local/testing artisan endpoint or fresh database transaction setup so tests execute in any order.

---

## 2. End-to-End Test Matrix (Happy + Unhappy Paths)

| Spec File | Flow Tested | Happy Path Assertion | Unhappy Path Assertion |
| :--- | :--- | :--- | :--- |
| `01-public-directory.spec.ts` | Visitor searches doctor & uses AI department helper | Filters by department, switches currency to `USD`, opens AI drawer and receives department suggestion | Empty search query shows graceful empty state; mocked Groq `500` shows fallback message without crashing |
| `02-walkin-and-claim.spec.ts` | Receptionist registers walk-in; patient claims online | Reception creates walk-in (`PAT-...` + `claim_code`); patient registers with claim code and sees prior visit | Wrong `claim_code` blocks registration with inline error; patient cannot view another patient's URL (`403`) |
| `03-multi-shift-booking.spec.ts` | Doctor adds 2 shifts; patient books & cancels | Doctor creates Morning & Evening shifts; patient books `#01`, cancels `> 2h` early, rebooks `#02` | Cancellation `< 2h` before shift disables button / shows error; booking full shift shows capacity-full alert |
| `04-opd-triage-consult.spec.ts` | Check-in vitals + AI triage + doctor SOAP note | Reception records `BP 185/120` (Critical flag); Doctor opens AI drawer, inserts SOAP draft, completes visit | Submitting consultation without required `diagnosis` shows field validation error |
| `05-ipd-billing-print.spec.ts` | Admit bed, transfer ward, discharge, pay & print | Admits to General Ward, transfers to ICU, discharges, generates multi-currency invoice, opens 80mm & A4 print views | Attempting to edit or add items to a `paid` invoice is blocked (`403`/disabled controls) |

---

## 3. Explicit Coverage Gaps (Acknowledged Limitations)

- **Physical Thermal Printer Hardware Output:** Playwright verifies `@media print` CSS layout rules, dimensions (`80mm` vs `A4`), and `.no-print` element hiding, but cannot verify physical USB/Bluetooth thermal printer paper feed.
- **Live External Groq Latency Variance:** CI runs against deterministic mocked Groq responses for speed and zero quota consumption; live Groq API integration is verified manually via an opt-in smoke test (`@live-groq`).
