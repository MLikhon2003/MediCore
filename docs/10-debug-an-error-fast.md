# Fast Deterministic Debugging Protocol (`docs/10-debug-an-error-fast.md`)

**Core Rule:** Never guess or apply blind patches. Follow the 8-step evidence-first protocol for every bug in MediCore Hospital v1.

---

## 1. Mandatory 8-Step Debugging Protocol

1. **Read Full Stack Trace & Exact Files:** Inspect `storage/logs/laravel.log` (or Render container logs) and open every `file:line` referenced in the trace.
2. **State Expected vs. Actual Behavior in 1 Line:** e.g., *"Expected serial `#05` after `#04` was cancelled `3h` early; actual assigned `#04` causing duplicate key violation."*
3. **List 3 Hypotheses Ranked by Likelihood:** Rank by concrete mechanism (concurrency lock, timezone offset, query scope), not guesswork.
4. **Prove or Kill Each Hypothesis with Evidence:** Write a 10-line PHPUnit test or run a targeted query/log assertion to falsify hypotheses until the root cause is proven.
5. **Fix the Root Cause, Not the Symptom:** Repair the underlying invariant in the Service/Policy/CSS layer.
6. **Search the Entire Repo for the Same Pattern:** Run `grep` / codebase search for identical logic across sibling services or Blade templates.
7. **Add a Permanent Regression Test:** Commit a PHPUnit or Playwright test that fails without the fix and passes with it.
8. **Document Root Cause & Prevention in 2 Lines:** Summarize why it broke and the structural guard preventing recurrence.

---

## 2. Project-Specific High-Risk Failure Playbooks

### Playbook A: MySQL `Deadlock found when trying to get lock` (`SQLSTATE 40001`) on Concurrent Serial Booking
- **Check:** Verify `SerialBookingService::book()` acquires locks in deterministic order: first `DoctorShiftCounter::lockForUpdate()`, then reads `appointments` count. Never lock `appointments` before `doctor_shift_counters`.
- **Verify:** Run `php artisan test --filter=SerialBookingConcurrencyTest`.

### Playbook B: IPD Noon-Cutoff Billing Off-By-One Day
- **Check:** Compare `Asia/Dhaka` (`APP_TIMEZONE`) timestamps in `InpatientBillingService::calculateBilledDays($start, $end)`. Ensure both timestamps are normalized to hospital timezone before counting `12:00:00` noon boundaries, and enforce `max(1, $days)`.
- **Verify:** Test same-day morning-to-afternoon (`1` day), afternoon-to-evening (`1` day), and overnight crossing noon (`2` days).

### Playbook C: Groq Slide-Over Drawer Returns `500` Instead of Graceful Fallback
- **Check:** Inspect `GroqCopilotService::ask()` `try/catch` block for `Illuminate\Http\Client\ConnectionException` and `RequestException` (`429` / `503`), ensuring `timeout(5)` is set and fallback JSON (`200`) is returned.

### Playbook D: Render Free Container `502 Bad Gateway` or Lost Sessions
- **Check:** Confirm `Dockerfile` starts both `php-fpm` and `nginx` in foreground via supervisor/entrypoint script, `PORT` env var is bound in Nginx config, and `SESSION_DRIVER=database` is active.
