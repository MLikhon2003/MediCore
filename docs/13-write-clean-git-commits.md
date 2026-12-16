# Git Workflow & Clean Commit Standard (`docs/13-write-clean-git-commits.md`)

**Branch Convention:** `agent/ai-hospital-management-system`  
**Commit Format:** `agent: <type>(<scope>): <imperative subject>`

---

## 1. Commit Rules

- **Allowed Types:** `feat`, `fix`, `refactor`, `chore`, `docs`, `test`, `style`
- **Subject Line:** Imperative mood, lowercase after colon, **maximum 50 characters** (excluding `agent: ` prefix if needed, keep total line concise), no trailing period.
- **Body (Required for non-trivial commits):** Blank line after subject, wrapped at **72 characters**, explaining **WHY** the change was made and referencing the Implementation Plan step or Spec ID (e.g., `Ref: Step-4 / Spec-B`).
- **Separation of Concerns:** Never mix a refactor with a behavior change or a schema migration in the same commit.
- **Protected Files (NEVER Commit):** `.env`, `.env.local`, `storage/*.key`, `database/*.sqlite`, `node_modules/`, `vendor/`, `public/build/` (built inside Docker/CI).

---

## 2. Example Commit Sequence

```text
agent: chore(scaffold): init laravel 11 with medicore design tokens

Configure Tailwind CSS theme tokens from DESIGN.md and add multi-stage
Dockerfile for free-tier Render deployment.
Ref: Step-1

agent: feat(db): add 19 normalized innodb migrations and seeders

Create relational schema for multi-shift scheduling, unified OPD queue,
IPD ward stays, multi-currency billing, and audit logs.
Ref: Step-2

agent: feat(booking): implement atomic serial locking engine

Use DB::transaction and lockForUpdate on doctor_shift_counters to
prevent serial collisions under concurrent bookings.
Ref: Step-4 / Spec-B
```

---

## 3. Pre-Commit Staging Protocol

1. Run `git status` and `git diff --staged` to verify zero secrets or unrelated edits.
2. Group staged files into single-purpose commits and present the commit plan (files + message) before executing `git commit`.
