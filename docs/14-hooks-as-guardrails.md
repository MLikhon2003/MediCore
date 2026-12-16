# AI Agent & Repository Guardrail Hooks (`docs/14-hooks-as-guardrails.md`)

**Stack:** Laravel 11 (PHP 8.2, Composer, Pint, PHPUnit) + Vite / Tailwind CSS (npm)  
**Objective:** Automated deterministic guardrails (`PreToolUse`, `PostToolUse`, `Stop`, `Notification`) keeping scripts under 20 lines each with non-zero exit codes on violation.

---

## 1. Hook Scripts (`.claude/hooks/` or `.agent/hooks/`)

### 1. `pre_protect_paths.sh` (`PreToolUse` — Block Protected Files)
```bash
#!/usr/bin/env bash
FILE="$1"
case "$FILE" in
  .env|.env.production|render.yaml|database/migrations/*)
    echo "BLOCKED: Protected path ($FILE). Request explicit approval first." >&2
    exit 2
    ;;
esac
exit 0
```

### 2. `post_lint_check.sh` (`PostToolUse` — PHP Syntax, Pint & Asset Check)
```bash
#!/usr/bin/env bash
FILE="$1"
if [[ "$FILE" == *.php ]]; then
  php -l "$FILE" >/dev/null || exit 1
  ./vendor/bin/pint --test "$FILE" || exit 1
fi
exit 0
```

### 3. `stop_test_gate.sh` (`Stop` — Run Feature & Unit Suite Before Ending Session)
```bash
#!/usr/bin/env bash
php artisan test --stop-on-failure || {
  echo "BLOCKED: PHPUnit test suite failed. Fix failing tests before finishing." >&2
  exit 1
}
exit 0
```

### 4. `notify_attention.sh` (`Notification` — Terminal Bell & Alert)
```bash
#!/usr/bin/env bash
printf '\a[MediCore Agent] Input or approval required: %s\n' "$1"
exit 0
```

---

## 2. Hook Settings Configuration (`.claude/settings.json` / `.agent/settings.json`)

```json
{
  "hooks": {
    "PreToolUse": [
      { "matcher": "Edit|Write", "command": "bash .agent/hooks/pre_protect_paths.sh \"$FILE_PATH\"" }
    ],
    "PostToolUse": [
      { "matcher": "Edit|Write", "command": "bash .agent/hooks/post_lint_check.sh \"$FILE_PATH\"" }
    ],
    "Stop": [
      { "command": "bash .agent/hooks/stop_test_gate.sh" }
    ],
    "Notification": [
      { "command": "bash .agent/hooks/notify_attention.sh \"$NOTIFICATION_MESSAGE\"" }
    ]
  }
}
```

---

## 3. Intentional Trigger Verification

1. **Test `PreToolUse`:** Attempt simulated write check on `.env` -> exits `2` with `BLOCKED: Protected path (.env)`.
2. **Test `PostToolUse`:** Introduce a missing semicolon in a scratch PHP file -> exits `1` reporting exact `Parse error` line.
3. **Test `Stop`:** Run `bash .agent/hooks/stop_test_gate.sh` -> runs `php artisan test` and exits `0` only when all tests pass.
