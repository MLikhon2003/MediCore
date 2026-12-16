# MediCore Hospital | Trusted Multi-Specialty Hospital & Clinic

## Overview

**Product:** MediCore Hospital | Trusted Multi-Specialty Hospital & Clinic
**URL:** https://medicorehospital.framer.media/
**Surface type:** marketing
**Audience:** Developers and technical decision-makers
**Brand character:** Conversion-focused marketing presence with a rich, diverse color palette and 6 typefaces.

> **Note:** Surface detection confidence is low. Verify the inferred audience and brand context before relying on this file.

### Design Principles

- Consistency over novelty — reuse existing patterns before inventing new ones.
- Token-driven — every visual decision references a token, not a magic number.
- Accessible by default — compliance is a baseline, not a feature.

## Colors

| Token | Value | Role |
|-------|-------|------|
| color-8 | `#EFF0FE` | Background |
| color-4 | `#E4C9D6` | Surface |
| color-5 | `#CBCDFA` | Surface |
| color-6 | `#E2E4FD` | Surface |
| color-1 | `#1A1A1A` | Text Primary |
| color-2 | `#0000EE` | Text Primary |
| color-3 | `#9089F0` | Background Dark |
| color-7 | `#EDF0F3` | Text Light |
| color-9 | `#FFFFFF` | Text Light |

## Typography

**Font stack:** Fraunces, Switzer, Manrope, Inter, sans-serif, Times New Roman

| Level | Size | Usage |
|-------|------|-------|
| text-xs | 12px | Captions, metadata |
| text-sm | 14px | Labels, secondary text |
| text-base | 16px | Body text (default) |
| text-lg | 20px | Subheadings, emphasis |

**Weight scale:** 400 · 500 · 600
**Line heights:** 28px · 24px · 22.4px · 19.2px · 16.8px

## Spacing

**Base unit:** 4px

`space-1: 2px` · `space-2: 4px` · `space-3: 5px` · `space-4: 6px` · `space-5: 8px` · `space-6: 10px` · `space-7: 12px` · `space-8: 16px` · `space-9: 18px` · `space-10: 20px` · `space-11: 24px` · `space-12: 40px` · `space-13: 48px` · `space-14: 60px` · `space-15: 80px` · `space-16: 94px`

## Shapes

**Border radius:** `radius-sm: 4px` · `radius-md: 8px` · `radius-lg: 10px` · `radius-xl: 11px` · `radius-full: 16px` · `radius-6: 18px` · `radius-7: 20px`

## Elevation

- **shadow-sm:** `rgb(26, 26, 26) 2px 2px 0px 0px`
- **shadow-md:** `rgb(0, 0, 0) 0px 0px 0px 1px inset`
- **shadow-lg:** `rgba(0, 0, 0, 0.17) 0px 0.602187px 1.56569px -1.5px, rgba(0, 0, 0, 0.14) 0px 2.28853px 5.95019px -3px, rgba(0, 0, 0, 0.02) 0px 10px 26px -4.5px`

## Motion

- **duration-fast:** `all`
- **duration-fast:** `background, box-shadow`
- **duration-fast:** `none`

## Components

- **Buttons:** 4 detected
- **Links:** 31 detected
- **Inputs:** 28 detected
- **Navigation:** 1 elements
- **Lists:** 2 detected
- **Forms:** 2 detected
- **Images:** 147 detected

## Do's and Don'ts

### Do

- Reference tokens by name, not raw values — agents and developers should use `color.text.primary`, not `#171717`.
- Define all interactive states: default, hover, focus-visible, active, disabled.
- Use the spacing scale for all padding, margin, and gap values.
- Write content in sentence case. Reserve ALL CAPS for acronyms only.
- Test every component at the smallest and largest breakpoint before shipping.

### Don't

- Do not introduce colors outside the extracted palette.
- Do not use arbitrary spacing values — stick to the scale.
- Do not mix border-radius values. Pin to the detected set (4px, 8px, 10px, 11px, 16px, 18px, 20px).
- Do not use full-uppercase text for body or paragraph content.
- Do not nest interactive elements (e.g. buttons inside links).
- Do not ship components without defining hover, focus-visible, and disabled states.

## Writing Tone

Concise, confident, implementation-focused. Avoid filler preambles.

## Authoring Workflow

When creating or updating a component guideline for this system, follow this sequence:

1. **State the intent** — one sentence on what the component does and why it exists.
2. **Map tokens** — list every color, spacing, typography, and radius token the component uses. No raw values.
3. **Define anatomy** — break the component into named parts (container, label, icon, etc.) with their token assignments.
4. **Specify states** — document every state: default, hover, focus-visible, active, disabled, loading, error, empty.
5. **Describe interactions** — keyboard, pointer, and touch behavior, including edge cases (long content, overflow, truncation).
6. **Add accessibility criteria** — write testable pass/fail checks (e.g. "focus ring must be visible at 3:1 contrast").
7. **List anti-patterns** — concrete examples of misuse with a brief explanation of why each is wrong.
8. **Close with a QA checklist** — a mechanical list of verifiable items (see Definition of Done below).

## Required Output Structure

Every component guideline produced from this system must contain these sections, in order:

1. Overview — purpose, when to use, when not to use.
2. Tokens and foundations — all referenced tokens from the tables above.
3. Anatomy and variants — named parts, variant matrix, responsive behavior.
4. States and interactions — full state table, keyboard/pointer/touch behavior.
5. Accessibility — ARIA attributes, contrast requirements, focus management, screen reader behavior.
6. Content guidelines — copy length, tone, capitalisation, placeholder text rules.
7. Anti-patterns — explicit examples of what not to build, with reasoning.

## Component Requirements

Every component built against this system must:

- Reference only tokens defined in the tables above — no hardcoded hex, px, or font values.
- Define all interactive states: default, hover, focus-visible, active, disabled, loading, error.
- Specify responsive behavior at the smallest and largest supported breakpoint.
- Handle edge cases: empty state, overflow / truncation, maximum content length.
- Include keyboard navigation (Tab, Enter, Escape, Arrow keys where applicable).
- Document ARIA roles, labels, and live-region behavior where relevant.
- Include known page component density: - **Buttons:** 4 detected
- **Links:** 31 detected
- **Inputs:** 28 detected
- **Navigation:** 1 elements
- **Lists:** 2 detected
- **Forms:** 2 detected
- **Images:** 147 detected

## Definition of Done

A component is not complete until every item below is checked:

- Renders correctly in its default state (smoke test).
- All states documented and visually verified (hover, focus, disabled, loading, error, empty).
- All visual values use design tokens — zero hardcoded values.
- Keyboard navigation works without a pointer.
- No critical accessibility violations (contrast, ARIA, focus order).
- Tested at smallest and largest breakpoint.
- Anti-patterns section lists at least one concrete misuse example.
- Documentation covers purpose, usage, props/API, and limitations.
