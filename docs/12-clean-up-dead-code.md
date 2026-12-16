# Dead Code Cleanup Protocol (`docs/12-clean-up-dead-code.md`)

**Scope:** Entire repository (`app/`, `resources/views/`, `resources/js/`, `resources/css/`, `routes/`, `database/`, `composer.json`, `package.json`).

---

## 1. Targets to Audit & Remove

- **Orphaned Blade Views & Components:** Templates in `resources/views/` not referenced by any `view('...')`, `@include(...)`, or `<x-mc.*>` tag.
- **Unused Controllers, FormRequests, Policies & Service Methods:** Public methods not mapped in `routes/web.php` or called by any Service/Controller/Test.
- **Unused Dependencies:** Packages in `composer.json` or `package.json` with zero references across `app/`, `config/`, and `resources/`.
- **Commented-Out Code Blocks & Stale Debug Calls:** Any leftover `dd()`, `dump()`, `var_dump()`, `console.log()`, or commented-out Blade/PHP blocks.
- **Dead CSS & JS Modules:** Unused CSS classes in `resources/css/app.css` or unimported ES6 modules in `resources/js/modules/`.

---

## 2. Safe Deletion Workflow

1. **Search Before Every Deletion:** Run repository-wide search (`rg "<symbol_or_view_name>"`) checking dynamic Blade view names (e.g., `view("dashboards.{$role}")`), Eloquent observer/policy auto-discovery conventions, and route names before deleting any file.
2. **Atomic Small Commits:** Delete one logical group per commit (e.g., unused Blade partials -> unused JS helpers -> unused composer/npm packages).
3. **Verify After Every Single Commit:**
   ```bash
   ./vendor/bin/pint --test && npm run build && php artisan test
   ```
4. **Cleanup Report:** Record total files deleted, total lines removed, and any dynamic/convention-discovered classes intentionally retained.
