# MediCore Hospital — Repository Rules

**Repository:** `https://github.com/MLikhon2003/MediCore`  
**Author:** `MLikhon2003 <mondallikhon242@gmail.com>`

## Stack & Architecture
- **Backend:** Laravel 12 (`PHP 8.4+`), MVC + Service Layer, FormRequests, Policies, Observers.
- **Database:** MySQL 8.0+ (InnoDB) with `lockForUpdate()` concurrency guards and `bcmath` canonical `BDT` financial math.
- **Frontend:** Laravel Blade (`resources/views/`), Tailwind CSS (`DESIGN.md` tokens), and modular Vanilla JS (`resources/js/modules/`).
- **AI Assistant:** Groq REST API managed via `.env` (`GROQ_API_KEY`) or encrypted `system_settings` in `/admin/dashboard`.

## Conventions
- Keep `.env`, `storage/certs/`, and secret keys untracked and out of version control.
- Use only the 9 extracted `DESIGN.md` palette colors, pinned border radii (`4px`–`20px`), 4px spacing scale, `#1A1A1A` dark text on `#9089F0` buttons, sentence-case UI copy, and escaped `{{ }}` Blade output.
- Verify changes with `php vendor/bin/pint --test`, `npm run build`, and `php artisan test`.
