# MCP Server Integration Guide (`docs/07-mcp-server.md`)

**Objective:** Wire up Model Context Protocol (MCP) servers scoped strictly to this repository so AI coding agents (VSCode / Antigravity / Claude Code) can inspect the live MySQL schema, query official Laravel documentation, and verify rendered Blade/print UIs without guesswork or hardcoded secrets.

---

## 1. Selected Existing MCP Servers (Verified Sources)

1. **MySQL MCP Server (`@benborla29/mcp-server-mysql` — npm):** Well-maintained open-source MySQL MCP server providing read-only schema inspection and `EXPLAIN` query verification against local/test MySQL 8.0 databases.
2. **Playwright MCP Server (`@playwright/mcp` — Microsoft official):** Official browser automation MCP server for inspecting rendered MediCore Blade views at `360px` and `1280px` breakpoints, checking computed `DESIGN.md` tokens, and verifying `@media print` layouts.
3. **Context7 Documentation MCP (`@upstash/context7-mcp` — Upstash official):** Fetches up-to-date Laravel 11 and Tailwind CSS 3 documentation directly into context.

---

## 2. Project-Scoped `.mcp.json` Configuration

Save at repository root as `.mcp.json` (uses environment variables only; never commit `.env`):

```json
{
  "mcpServers": {
    "mysql-hms": {
      "command": "npx",
      "args": ["-y", "@benborla29/mcp-server-mysql"],
      "env": {
        "MYSQL_HOST": "${DB_HOST}",
        "MYSQL_PORT": "${DB_PORT}",
        "MYSQL_USER": "${DB_USERNAME}",
        "MYSQL_PASS": "${DB_PASSWORD}",
        "MYSQL_DB": "${DB_DATABASE}",
        "ALLOW_INSERT_OPERATION": "false",
        "ALLOW_UPDATE_OPERATION": "false",
        "ALLOW_DELETE_OPERATION": "false"
      }
    },
    "playwright-ui": {
      "command": "npx",
      "args": ["-y", "@playwright/mcp@latest", "--headless"]
    },
    "context7-docs": {
      "command": "npx",
      "args": ["-y", "@upstash/context7-mcp@latest"]
    }
  }
}
```

---

## 3. Allowed Tools & Single-Line Session Reference

Only expose the minimal read/inspection tools needed during development:
- `mysql-hms:query` — Run read-only `SHOW TABLES`, `DESCRIBE`, and `EXPLAIN` queries to verify InnoDB indexes and foreign keys.
- `playwright-ui:browser_navigate` — Open local `http://127.0.0.1:8000` routes to inspect Blade rendering and responsive breakpoints.
- `playwright-ui:browser_snapshot` — Capture accessibility tree and ARIA roles to validate WCAG 2.2 AA compliance.
- `context7-docs:get-library-docs` — Look up Laravel 11 / Tailwind 3 APIs when writing migrations, policies, or print styles.

---

## 4. End-to-End Verification Procedure

1. Ensure local MySQL 8.0 is running and `.env` is populated (`DB_HOST=127.0.0.1`, `DB_DATABASE=ai_hms_dev`).
2. Start the local server: `php artisan serve --port=8000`.
3. Trigger an end-to-end tool check from the AI coding client:
   - Call `mysql-hms:query` with `SELECT table_name, engine FROM information_schema.tables WHERE table_schema = DATABASE();` -> confirm all 19 tables report `InnoDB`.
   - Call `playwright-ui:browser_navigate` to `http://127.0.0.1:8000` -> confirm HTTP `200` and MediCore landing page renders cleanly.
