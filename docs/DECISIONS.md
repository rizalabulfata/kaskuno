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

## PRD v2 — Architecture Decisions (A1–A10)

| # | Decision |
|---|---|
| A1 | **Workspace-owned data.** All domain rows get `workspace_id`. The existing `user_id` column is **kept and re-defined as "created by"** (creator attribution). |
| A2 | **Explicit scoping, no global scope.** Queries use `->where('workspace_id', $workspace->id)` / `scopeInWorkspace()`; jobs/commands pass the workspace explicitly (no hidden "current workspace" state outside HTTP). |
| A3 | **Every user has exactly one *personal* workspace** (created automatically, single-member, cannot be invited into or deleted). All pre-existing data migrates into it. |
| A4 | **Current workspace** = `users.current_workspace_id`, validated against membership each request by middleware, shared to Inertia. |
| A5 | **Workspace owns period & timezone** (`period_start_day`, `timezone`) so all members see identical budgets/periods. User timezone remains for personal UI only. |
| A6 | **Actions get explicit `(User $actor, Workspace $workspace, …)`** signatures. |
| A7 | **Chat capture is channel-agnostic**: adapters (Telegram/WhatsApp) ⇄ normalized DTOs ⇄ one pipeline ⇄ `capture_drafts` ⇄ existing `CreateTransaction`. Nothing is saved to the ledger without a confirmed draft unless the user enabled auto-save. |
| A8 | **Webhooks are idempotent & async**: verify → persist `inbound_messages` (unique provider message id) → queue → 200 in < 1 s. |
| A9 | **Themes are CSS-variable packs** selected by `data-theme="<id>"` on `<html>`, orthogonal to light/dark (`.dark`) and to "Efek Retro" (full/light/off). Components consume **semantic tokens only**. |
| A10 | **Performance guard**: no new JS/CSS libraries without approval; theme CSS ≤ +2 KB gzip per theme; only the active theme's fonts download; pro themes use system fonts. |
| A11 | **Responsive breakpoint & layout contract**: `<768px` (mobile) uses bottom nav + FAB, single-column `max-w-[540px]` `px-4`, and bottom sheet with drag-dismiss; `768–1023px` (tablet `md`) uses a 64px icon rail sidebar with tooltips, `max-w-6xl`, 2-col card grids, and 420px right drawer; `>=1024px` (desktop `lg`) uses a collapsible 240px full sidebar (persisted in `localStorage`), `max-w-6xl`, 12-col dashboard grid, data tables, and 420px right drawer. |
