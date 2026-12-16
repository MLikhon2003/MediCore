# Full UI & UX Design Brief: MediCore Hospital (v1)

**Source of Truth:** `DESIGN.md` & `SKILL.md` (`design-system-medicore-hospital-trusted-multi-specialty-hospital-clinic`)  
**Audience:** Public visitors, patients, receptionists, doctors, and hospital administrators  
**Brand Vibe:** Calm, trustworthy, high-clarity clinical hospitality blending warm editorial serif headers (`Fraunces`) with crisp geometric UI controls (`Switzer` / `Manrope` / `Inter`) over soft periwinkle-lavender surfaces (`#EFF0FE`, `#E2E4FD`, `#CBCDFA`) and high-contrast ink (`#1A1A1A`).

---

## 1. Design Tokens (Authoritative — Zero Arbitrary Values Allowed)

### Color Palette (`DESIGN.md`)
| Token Name | Tailwind Alias | Hex Value | Semantic Role |
| :--- | :--- | :--- | :--- |
| `color-8` | `mc-bg` | `#EFF0FE` | Primary application canvas / page background |
| `color-9` | `mc-white` | `#FFFFFF` | Elevated cards, form inputs, print surfaces, light text on dark |
| `color-6` | `mc-surface-indigo` | `#E2E4FD` | Secondary cards, table headers, subtle containers |
| `color-5` | `mc-surface-lavender` | `#CBCDFA` | Active pills, selected shift chips, hover highlights |
| `color-4` | `mc-surface-pink` | `#E4C9D6` | Warm accent badges, triage/alert callout backgrounds |
| `color-3` | `mc-primary` | `#9089F0` | Primary CTA buttons, active navigation tabs, AI copilot trigger |
| `color-1` | `mc-ink` | `#1A1A1A` | Primary body text, headings, crisp borders (`shadow-sm`) |
| `color-2` | `mc-link` | `#0000EE` | Text links, interactive inline actions |
| `color-7` | `mc-light` | `#EDF0F3` | Muted dividers, disabled backgrounds, secondary light text |

### Typography Scale (`DESIGN.md`)
- **Font Families:**
  - Display / Page Titles: `Fraunces, "Times New Roman", serif`
  - UI / Body / Tables / Forms: `Switzer, Manrope, Inter, sans-serif`
- **Size & Line-Height Tokens:**
  - `text-xs`: `12px` / line-height `16.8px` — Badges, serial metadata, timestamps
  - `text-sm`: `14px` / line-height `19.2px` — Form labels, table cells, secondary captions
  - `text-base`: `16px` / line-height `22.4px` — Default body copy, clinical notes, chat messages
  - `text-lg`: `20px` / line-height `24px` (and `28px` for Fraunces card/section titles) — Subheadings, serial callouts
- **Font Weights:** `400` (Regular), `500` (Medium), `600` (SemiBold) only.
- **Copy Rule:** Sentence case across all labels, buttons, and headings; ALL CAPS reserved strictly for acronyms (`OPD`, `IPD`, `ICU`, `BDT`, `USD`, `SOAP`).

### Spacing, Shape & Elevation (`DESIGN.md`)
- **4px Spacing Scale:** `2px` (`space-1`), `4px` (`space-2`), `5px` (`space-3`), `6px` (`space-4`), `8px` (`space-5`), `10px` (`space-6`), `12px` (`space-7`), `16px` (`space-8`), `18px` (`space-9`), `20px` (`space-10`), `24px` (`space-11`), `40px` (`space-12`), `48px` (`space-13`), `60px` (`space-14`), `80px` (`space-15`), `94px` (`space-16`).
- **Pinned Border Radii:** `4px` (`radius-sm`), `8px` (`radius-md`), `10px` (`radius-lg`), `11px` (`radius-xl`), `16px` (`radius-full`), `18px` (`radius-6`), `20px` (`radius-7`).
- **Elevation Shadows:**
  - `shadow-sm`: `2px 2px 0px 0px rgb(26, 26, 26)` (Tactile neo-brutalist card/button edge)
  - `shadow-md`: `0px 0px 0px 1px inset rgb(0, 0, 0)` (Crisp hairline container border)
  - `shadow-lg`: `0px 0.6px 1.56px -1.5px rgba(0,0,0,0.17), 0px 2.29px 5.95px -3px rgba(0,0,0,0.14), 0px 10px 26px -4.5px rgba(0,0,0,0.02)` (Modals & slide-over AI drawer)

---

## 2. Role-Based User Journeys & Screen Layouts

### Breakpoints
- **Mobile (`360px – 767px`):** Single-column stacked cards, collapsible top drawer nav, sticky bottom action bar on booking/checkout, full-width (`100vw`) AI slide-over drawer.
- **Tablet (`768px – 1023px`):** 2-column grid for doctor directory and bed board; `420px` AI slide-over drawer.
- **Desktop (`1024px – 1280px+`):** Persistent `240px` left sidebar for authenticated staff/patient portals, `1280px` max-width centered container on `#EFF0FE` canvas, `440px` right slide-over AI copilot drawer.

### Core Screens & Visual Hierarchy
1. **Public Landing & Doctor Directory (`/` & `/doctors`):**
   - Hero banner on `mc-surface-indigo` (`#E2E4FD`) with `Fraunces` headline, live search bar (`name / specialty`), department filter pills (`mc-surface-lavender`), and currency toggle (`BDT` primary).
   - Doctor Cards (`mc-white`, `radius-7: 20px`, `shadow-sm`): Avatar/initials, Doctor Name (`Fraunces`), Department chip (`mc-surface-pink`), Shift pills (`Morning 09:00–13:00 • 8 left`), Consultation Fee, and **"Book Serial"** primary CTA (`mc-primary`).
2. **Receptionist Front-Desk Console (`/receptionist/dashboard`):**
   - Top KPI strip (Today's Bookings, Checked-In Waiting, Available Beds, Today's Collections in `BDT`).
   - Split workspace: **Live Unified Queue Table** (`#01`, `#02` with `Online` / `Walk-In` badge, status pill, Check-In Vitals modal trigger, 80mm Print Slip button) + **Quick Walk-In Registration** drawer.
3. **Doctor Consultation Workspace (`/doctor/queue` & `/doctor/consultations/{appointment}`):**
   - Left column (`320px`): Live Ordered Serial Queue with active patient highlight (`mc-surface-lavender`) and **Call Next / Skip / No-Show** controls.
   - Main column: Patient Header (Name, `patient_code`, Age/Sex, Allergies banner in `mc-surface-pink`), Intake Vitals card with red-flag indicators, Past Visits accordion, and SOAP Consultation Form + **"Open AI Copilot"** button.
4. **IPD Ward & Bed Board (`/receptionist/beds`):**
   - Grouped by Ward (`General`, `Semi-Private`, `Private Cabin`, `ICU`) with daily `BDT` rate.
   - Visual Bed Grid: `Available` (`mc-white` + `shadow-md`), `Occupied` (`mc-surface-indigo` + patient code + stay days), `Maintenance` (`mc-light`). Clicking a bed opens Admit / Transfer / Discharge modal.
5. **Itemized Billing & Dual Print (`/receptionist/invoices/{id}`):**
   - Line-item builder (Consultation, Auto-calculated IPD Bed Stays, Extra Services), Currency Switcher (`BDT` + live converted preview), Discount input with role cap indicator, Payment recorder, and two explicit print triggers: **Print 80mm Thermal** and **Print A4 Invoice**.
6. **Slide-Over Groq AI Copilot Drawer (Global Authenticated & Public Trigger):**
   - Floating bottom-right pill button (`mc-primary` `#9089F0`, `radius-full: 16px`, `shadow-sm`, `.no-print`).
   - Slides from right (`440px` desktop / `100%` mobile, `mc-white`, `shadow-lg`), displays active role context chip (e.g., *Clinical SOAP Copilot* or *Triage Assistant*), one-click contextual quick-prompt chips, message thread, **"Insert Draft into Form"** action button on clinical outputs, and persistent non-diagnostic safety footer.

---

## 3. Component Inventory & Required Interactive States

Every Blade UI primitive (`x-mc.button`, `x-mc.input`, `x-mc.card`, `x-mc.badge`, `x-mc.modal`, `x-mc.ai-drawer`) must implement all 8 states:
- **Default:** Token-mapped colors, `1px` `#1A1A1A` border or `shadow-sm`.
- **Hover:** Subtle elevation shift (`shadow-sm` offset transition `150ms ease`) or background shift (`#9089F0` -> `#7B73E6` / `#CBCDFA`).
- **Focus-Visible:** High-contrast `2px solid #0000EE` (`color-2`) outline with `2px` offset (`>= 3:1` contrast ratio).
- **Active:** Pressed `translate(1px, 1px)` collapsing `shadow-sm`.
- **Disabled:** `mc-light` (`#EDF0F3`) background, `cursor-not-allowed`, `opacity-60`, `aria-disabled="true"`.
- **Loading:** Inline SVG spinner + `aria-busy="true"` + pointer-events locked to prevent double form submission.
- **Error:** Border `#1A1A1A` paired with `mc-surface-pink` (`#E4C9D6`) callout + `role="alert"` error text.
- **Empty:** Centered `mc-surface-indigo` (`#E2E4FD`) container with clear next-step button.

---

## 4. Accessibility & Print Engineering

- **WCAG 2.2 AA:** Minimum `4.5:1` contrast (`#1A1A1A` on `#EFF0FE` is `16.1:1`; `#1A1A1A` on `#9089F0` is `6.4:1`—always use `#1A1A1A` dark text on `#9089F0` buttons rather than white text on `#9089F0` to exceed AA contrast!).
- **Keyboard Navigation:** Full `Tab` / `Shift+Tab` order, `Escape` closes modals and the AI slide-over drawer with focus restoration to the trigger button, `aria-live="polite"` on live queue updates and AI responses.
- **Print Stylesheets (`resources/css/print.css`):**
  - `80mm Thermal`: `@page { size: 80mm auto; margin: 3mm; }` — monochrome `#1A1A1A` high-contrast text, compact serial `#` or itemized receipt, hospital header, `patient_code` + `claim_code`.
  - `A4 Invoice / Visit Summary`: `@page { size: A4 portrait; margin: 14mm; }` — clean hospital letterhead, tabular itemized charges, dual-currency summary (`BDT` + selected currency), signature lines.
- **Design Direction Inspiration:** Inspired by modern clinical clarity patterns in **Linear** (keyboard-first queue density), **One Medical** (warm approachable patient booking), and **Stripe Billing** (transparent itemized ledger math)—adapted strictly to `DESIGN.md` tokens without copying proprietary assets.
