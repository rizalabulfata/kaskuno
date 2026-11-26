# Architectural & Product Decisions — KasKuno

This document records implementation assumptions and architectural decisions made during development, as required by PRD §15.

## Fase 0 — Fondasi

1. **Starter Kit Structure (`laravel new kaskuno --svelte --phpunit`)**
    - Laravel 13, Inertia.js v3 (`@inertiajs/svelte` v3), Svelte 5 (runes), Tailwind CSS v4, Laravel Fortify (with 2FA and Passkeys), and Laravel Wayfinder are installed.
    - Frontend uses `vite-plus` (`vp check`, `vp build`, `vp test`).
    - Persistent layouts are configured in `resources/js/app.ts` via `createInertiaApp({ layout })`.

2. **Database Compatibility (SQLite, MySQL 8, PostgreSQL)**
    - Enum columns (`retro_effects`, and future domain enums) are stored as `string` columns in migrations and cast to PHP backed enums on Eloquent models, avoiding MySQL-only `ENUM(...)` DDL differences across SQLite/MySQL/PostgreSQL.
    - All monetary amounts use `unsignedBigInteger` / `bigInteger` in integer Rupiah. No floats are used anywhere.

3. **Timezone Handling**
    - Application and database storage remain in `UTC`.
    - User-facing "today" and `FinancialPeriod` boundaries are computed using the authenticated user's `timezone` (default `Asia/Jakarta`) via `App\Support\FinancialPeriod` and `App\Http\Middleware\SetUserTimezone` (which binds the active timezone to the request/container for `today` calculations).

4. **Self-Hosted Fonts & Retro Effects**
    - `VT323` (400) and `IBM Plex Mono` (400, 700) Latin-subset `.woff2` files are self-hosted in `public/fonts/` (~46.5 KB total, within the 60 KB budget), replacing the default external Bunny Fonts `Instrument Sans` setup.
    - Retro effects default to `light` (`RetroEffects::Light`) and respect `prefers-reduced-motion`.

5. **Language & Localization**
    - Default `APP_LOCALE` and `APP_FALLBACK_LOCALE` are set to `id` (Indonesian).
    - UI strings are centralized in `lang/id/` and shared to Svelte via a lightweight translation helper (`resources/js/lib/i18n.ts`).
