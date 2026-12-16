---
name: design-system-medicore-hospital-trusted-multi-specialty-hospital-clinic
description: >
  Apply the MediCore Hospital | Trusted Multi-Specialty Hospital & Clinic design system when building or updating UI.
  Use when creating components, choosing colors or typography,
  or reviewing designs for marketing interfaces.
---

# MediCore Hospital | Trusted Multi-Specialty Hospital & Clinic — Design System Skill

## When to Use

- Building new UI components for MediCore Hospital | Trusted Multi-Specialty Hospital & Clinic.
- Reviewing or updating existing component styles.
- Choosing colors, typography, or spacing for marketing pages.
- Checking designs against the extracted token set.

## Context

- **Product:** MediCore Hospital | Trusted Multi-Specialty Hospital & Clinic — https://medicorehospital.framer.media/
- **Surface:** marketing
- **Audience:** Developers and technical decision-makers
- **Character:** Conversion-focused marketing presence with a rich, diverse color palette and 6 typefaces.

## Tokens

### Colors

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

### Typography

**Font stack:** Fraunces, Switzer, Manrope, Inter, sans-serif, Times New Roman

| Level | Size | Usage |
|-------|------|-------|
| text-xs | 12px | Captions, metadata |
| text-sm | 14px | Labels, secondary text |
| text-base | 16px | Body text (default) |
| text-lg | 20px | Subheadings, emphasis |

**Weight scale:** 400 · 500 · 600
**Line heights:** 28px · 24px · 22.4px · 19.2px · 16.8px

### Spacing

**Base unit:** 4px

`space-1: 2px` · `space-2: 4px` · `space-3: 5px` · `space-4: 6px` · `space-5: 8px` · `space-6: 10px` · `space-7: 12px` · `space-8: 16px` · `space-9: 18px` · `space-10: 20px` · `space-11: 24px` · `space-12: 40px` · `space-13: 48px` · `space-14: 60px` · `space-15: 80px` · `space-16: 94px`

### Shapes

**Border radius:** `radius-sm: 4px` · `radius-md: 8px` · `radius-lg: 10px` · `radius-xl: 11px` · `radius-full: 16px` · `radius-6: 18px` · `radius-7: 20px`

### Elevation

- **shadow-sm:** `rgb(26, 26, 26) 2px 2px 0px 0px`
- **shadow-md:** `rgb(0, 0, 0) 0px 0px 0px 1px inset`
- **shadow-lg:** `rgba(0, 0, 0, 0.17) 0px 0.602187px 1.56569px -1.5px, rgba(0, 0, 0, 0.14) 0px 2.28853px 5.95019px -3px, rgba(0, 0, 0, 0.02) 0px 10px 26px -4.5px`

### Motion

- **duration-fast:** `all`
- **duration-fast:** `background, box-shadow`
- **duration-fast:** `none`

## Component Inventory

- **Buttons:** 4 detected
- **Links:** 31 detected
- **Inputs:** 28 detected
- **Navigation:** 1 elements
- **Lists:** 2 detected
- **Forms:** 2 detected
- **Images:** 147 detected

## Constraints

### Always

- Use tokens from the tables above — do not introduce new values.
- Include hover, focus-visible, and disabled states for interactive elements.
- Follow the 4px spacing grid.
- Meet WCAG 2.2 AA contrast minimums.

### Never

- Do not introduce colors outside the extracted palette.
- Do not use arbitrary spacing values — stick to the scale.
- Do not mix border-radius values. Pin to the detected set (4px, 8px, 10px, 11px, 16px, 18px, 20px).
- Do not use full-uppercase text for body or paragraph content.
- Do not nest interactive elements (e.g. buttons inside links).
- Do not ship components without defining hover, focus-visible, and disabled states.

## Tone

Concise, confident, implementation-focused. Avoid filler preambles.

## Authoring Workflow

When creating or documenting a component for this system:

1. State intent — one sentence on purpose.
2. Map tokens — list every token the component uses.
3. Define anatomy — named parts with token assignments.
4. Specify states — default, hover, focus-visible, active, disabled, loading, error, empty.
5. Describe interactions — keyboard, pointer, touch, edge cases.
6. Add a11y criteria — testable pass/fail checks.
7. List anti-patterns — concrete misuse examples.
8. Close with the Definition of Done checklist.

## Output Structure

Component guidelines must contain, in order:

1. Overview (purpose, when to use, when not to use)
2. Tokens and foundations
3. Anatomy, variants, responsive behavior
4. States and interactions
5. Accessibility (ARIA, contrast, focus, screen reader)
6. Content guidelines (copy rules, tone)
7. Anti-patterns with reasoning

## Component Requirements

- Reference only tokens from the tables above.
- Define all states: default, hover, focus-visible, active, disabled, loading, error.
- Handle edge cases: empty, overflow, truncation, max content.
- Include keyboard navigation behavior.
- Document ARIA roles and labels.

## Definition of Done

- Default state renders (smoke test).
- All states visually verified.
- Zero hardcoded visual values — tokens only.
- Keyboard navigation works without pointer.
- No critical a11y violations.
- Tested at min and max breakpoint.
- At least one anti-pattern documented.
- Purpose, usage, and limitations documented.
